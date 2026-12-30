<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Kamar;
use App\Models\Payment;
use App\Models\PaymentLog;
use App\Services\BookingService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    public function __construct(
        private readonly MidtransService $midtransService,
        private readonly BookingService $bookingService,
    ) {
    }

    public function handle(Request $request)
    {
        $raw = $request->getContent();
        $payload = json_decode($raw, true);

        if (!is_array($payload)) {
            PaymentLog::create([
                'payment_id' => null,
                'event' => 'midtrans.invalid_payload',
                'signature_valid' => false,
                'payload' => $raw,
            ]);

            return response()->json(['message' => 'Payload tidak valid.'], 400);
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $payment = $orderId !== ''
            ? Payment::with(['booking'])->where('order_id', $orderId)->first()
            : null;

        $signatureValid = $this->midtransService->verifySignature($payload);

        if (!$payment) {
            // Tombol "Test notification URL" di dashboard Midtrans mengirim
            // notifikasi contoh ber-order_id "payment_notif_test_..." yang
            // ditandatangani dengan Signature Secret Key kita. Bukan transaksi
            // nyata, jadi cukup dicatat dan dibalas 200 agar dashboard hijau.
            if ($signatureValid && str_starts_with($orderId, 'payment_notif_test_')) {
                PaymentLog::create([
                    'payment_id' => null,
                    'event' => 'midtrans.test_notification',
                    'signature_valid' => true,
                    'payload' => $raw,
                ]);

                return response()->json(['status' => 'ok', 'message' => 'Notifikasi uji diterima.']);
            }

            PaymentLog::create([
                'payment_id' => null,
                'event' => 'midtrans.unknown_order',
                'signature_valid' => $signatureValid,
                'payload' => $raw,
            ]);

            return response()->json(['message' => 'Order tidak dikenal.'], 400);
        }

        if (!$signatureValid) {
            PaymentLog::create([
                'payment_id' => $payment->id,
                'event' => 'midtrans.invalid_signature',
                'signature_valid' => false,
                'payload' => $raw,
            ]);

            return response()->json(['message' => 'Signature tidak valid.'], 400);
        }

        $grossAmount = (string) ($payload['gross_amount'] ?? '0');

        if ((int) round((float) $grossAmount) !== (int) $payment->amount) {
            PaymentLog::create([
                'payment_id' => $payment->id,
                'event' => 'midtrans.amount_mismatch',
                'signature_valid' => true,
                'payload' => $raw,
            ]);

            return response()->json(['message' => 'Nominal pembayaran tidak sesuai.'], 400);
        }

        PaymentLog::create([
            'payment_id' => $payment->id,
            'event' => 'midtrans.notification',
            'signature_valid' => true,
            'payload' => $raw,
        ]);

        $this->applyNotification($payment->id, $payload);

        return response()->json(['status' => 'ok']);
    }

    /**
     * Terapkan perubahan status secara idempotent di dalam transaksi.
     */
    private function applyNotification(int $paymentId, array $payload): void
    {
        DB::transaction(function () use ($paymentId, $payload) {
            $payment = Payment::query()->whereKey($paymentId)->lockForUpdate()->first();

            if (!$payment) {
                return;
            }

            $booking = Booking::query()->whereKey($payment->booking_id)->lockForUpdate()->first();

            if (!$booking) {
                return;
            }

            $kamar = Kamar::query()->whereKey($booking->kamar_id)->lockForUpdate()->first();

            $transactionStatus = (string) ($payload['transaction_status'] ?? '');
            $fraudStatus = (string) ($payload['fraud_status'] ?? '');
            $mapped = $this->midtransService->mapTransactionStatus($transactionStatus, $fraudStatus);

            $payment->transaction_id = $payload['transaction_id'] ?? $payment->transaction_id;
            $payment->method = $payload['payment_type'] ?? $payment->method;

            $rawPayload = is_array($payment->raw_payload) ? $payment->raw_payload : [];
            $rawPayload['notification'] = $payload;
            $payment->raw_payload = $rawPayload;

            if ($mapped === null) {
                $payment->save();

                return;
            }

            if ($mapped === 'paid') {
                // Payment yang sudah refunded tidak boleh kembali menjadi paid.
                if ($payment->status === Payment::STATUS_REFUNDED) {
                    $payment->save();

                    return;
                }

                // Idempotent: jangan ubah paid_at jika sudah pernah paid.
                if ($payment->status !== Payment::STATUS_PAID) {
                    $payment->status = Payment::STATUS_PAID;
                    $payment->paid_at ??= now();
                }

                if ($booking->status === Booking::STATUS_PENDING_PAYMENT) {
                    // Selaraskan juga saat notifikasi paid datang berulang.
                    // Webhook adalah sumber kebenaran status pembayaran.
                    $booking->status = Booking::STATUS_MENUNGGU_KONFIRMASI;
                    $booking->save();
                    // Kamar tetap Dipesan sampai pemilik menekan Konfirmasi.
                } elseif (!in_array($booking->status, [
                    Booking::STATUS_MENUNGGU_KONFIRMASI,
                    Booking::STATUS_CONFIRMED,
                    Booking::STATUS_COMPLETED,
                ], true)) {
                    // Dana masuk setelah booking expired/dibatalkan/ditolak:
                    // catat sebagai anomali agar admin bisa memproses refund.
                    $rawPayload['paid_after_booking_status'] = $booking->status;
                    $payment->raw_payload = $rawPayload;
                }

                $payment->save();

                return;
            }

            // Pembayaran yang sudah paid/refunded tidak boleh diturunkan oleh
            // notifikasi pending/expired/failed yang datang terlambat.
            if (in_array($payment->status, [Payment::STATUS_PAID, Payment::STATUS_REFUNDED], true)) {
                if ($mapped === 'refunded' && $payment->status === Payment::STATUS_PAID) {
                    $statusSebelum = $booking->status;
                    $payment->status = Payment::STATUS_REFUNDED;
                    $payment->save();

                    if (!in_array($booking->status, [Booking::STATUS_REFUNDED, Booking::STATUS_CANCELLED, Booking::STATUS_EXPIRED], true)) {
                        $booking->status = Booking::STATUS_REFUNDED;
                        $booking->save();
                    }

                    // Hanya lepas kamar jika booking sebelumnya masih mengikat
                    // kamar. Booking yang sudah rejected/expired/cancelled/completed
                    // sudah melepas kamarnya, jadi status Penuh manual dari pemilik
                    // tidak boleh tertimpa menjadi Tersedia.
                    if (in_array($statusSebelum, [
                        Booking::STATUS_PENDING_PAYMENT,
                        Booking::STATUS_MENUNGGU_KONFIRMASI,
                        Booking::STATUS_CONFIRMED,
                    ], true)) {
                        $this->bookingService->releaseKamar($kamar, $booking->id);
                    }
                } else {
                    $payment->save();
                }

                return;
            }

            $payment->status = match ($mapped) {
                'failed' => Payment::STATUS_FAILED,
                'expired' => Payment::STATUS_EXPIRED,
                'refunded' => Payment::STATUS_REFUNDED,
                default => $payment->status,
            };
            $payment->save();

            if ($booking->status !== Booking::STATUS_PENDING_PAYMENT) {
                return;
            }

            if ($mapped === 'expired') {
                $booking->status = Booking::STATUS_EXPIRED;
                $booking->save();
                $this->bookingService->releaseKamar($kamar, $booking->id);
            } elseif ($mapped === 'failed' || $mapped === 'refunded') {
                $booking->status = Booking::STATUS_CANCELLED;
                $booking->save();
                $this->bookingService->releaseKamar($kamar, $booking->id);
            }
        });
    }
}
