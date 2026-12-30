<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransService
{
    /**
     * Minta token Snap ke Midtrans untuk pembayaran DP.
     *
     * @return array<string, mixed> Respons Snap (berisi token dan redirect_url).
     */
    public function createSnapTransaction(Booking $booking, Payment $payment): array
    {
        $serverKey = trim((string) config('midtrans.server_key'));

        if ($serverKey === '') {
            throw new RuntimeException('Server Key Midtrans belum diisi di .env.');
        }

        $expiryMinutes = max(1, (int) config('booking.payment_expiry_minutes', 30));
        $dpPersen = (int) config('booking.dp_percent', 20);
        $namaKamar = $booking->kamar?->kode_kamar ?? $booking->kamar_id;

        $payload = [
            'transaction_details' => [
                'order_id' => $payment->order_id,
                'gross_amount' => (int) $payment->amount,
            ],
            'item_details' => [
                [
                    'id' => 'DP-'.$booking->kode_booking,
                    'price' => (int) $payment->amount,
                    'quantity' => 1,
                    'name' => Str::limit("DP {$dpPersen}% Booking Kamar {$namaKamar}", 50, ''),
                ],
            ],
            'customer_details' => array_filter([
                'first_name' => Str::limit((string) $booking->nama_penyewa, 50, ''),
                'email' => $booking->email,
                'phone' => $booking->whatsapp,
            ]),
            'expiry' => [
                'start_time' => now()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => $expiryMinutes,
            ],
        ];

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout((int) config('midtrans.http_timeout', 20))
                ->post(rtrim((string) config('midtrans.snap_base_url'), '/').'/snap/v1/transactions', $payload);
        } catch (HttpClientException $e) {
            // Timeout / DNS / koneksi gagal melempar ConnectionException yang
            // bukan RuntimeException; bungkus agar pemanggil bisa menanganinya.
            throw new RuntimeException('Midtrans tidak dapat dihubungi (koneksi gagal atau timeout). Coba lagi beberapa saat lagi.', 0, $e);
        }

        $json = $response->json();

        if (!$response->successful() || !is_array($json) || empty($json['token'])) {
            $message = is_array($json)
                ? ($json['error_messages'][0] ?? $json['status_message'] ?? 'Gagal membuat transaksi Midtrans.')
                : 'Gagal membuat transaksi Midtrans.';

            throw new RuntimeException('Midtrans: '.$message);
        }

        return $json;
    }

    /**
     * Proses refund transaksi yang sudah dibayar melalui Midtrans.
     *
     * @return array<string, mixed> Respons refund Midtrans.
     */
    public function refund(Payment $payment, string $reason): array
    {
        $serverKey = trim((string) config('midtrans.server_key'));

        if ($serverKey === '') {
            throw new RuntimeException('Server Key Midtrans belum diisi di .env.');
        }

        $payload = [
            'refund_key' => 'REFUND-'.$payment->order_id,
            'amount' => (int) $payment->amount,
            'reason' => Str::limit($reason, 200, ''),
        ];

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout((int) config('midtrans.http_timeout', 20))
                ->post(
                    rtrim((string) config('midtrans.api_base_url'), '/').'/v2/'.rawurlencode($payment->order_id).'/refund',
                    $payload
                );
        } catch (HttpClientException $e) {
            throw new RuntimeException('Midtrans tidak dapat dihubungi (koneksi gagal atau timeout). Coba lagi beberapa saat lagi.', 0, $e);
        }

        $json = $response->json();

        if (!$response->successful() || !is_array($json) || (string) ($json['status_code'] ?? '') !== '200') {
            $message = is_array($json)
                ? ($json['error_messages'][0] ?? $json['status_message'] ?? 'Refund ditolak Midtrans.')
                : 'Refund ditolak Midtrans.';

            throw new RuntimeException('Midtrans: '.$message);
        }

        return $json;
    }

    /**
     * Verifikasi signature_key webhook Midtrans.
     *
     * SHA512(order_id + status_code + gross_amount + Signature Secret Key).
     * Jika Signature Secret Key belum dipisah, config fallback ke Server Key.
     */
    public function verifySignature(array $payload): bool
    {
        $secret = trim((string) (config('midtrans.signature_secret_key') ?: config('midtrans.server_key')));

        if ($secret === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Petakan transaction_status Midtrans ke kelompok status internal.
     */
    public function mapTransactionStatus(string $transactionStatus, string $fraudStatus = ''): ?string
    {
        return match (strtolower($transactionStatus)) {
            'capture' => match (strtolower($fraudStatus)) {
                'challenge' => 'pending',
                'deny' => 'failed',
                default => 'paid',
            },
            'authorize' => 'pending',
            'settlement' => 'paid',
            'pending' => 'pending',
            'deny', 'cancel', 'failure' => 'failed',
            'expire' => 'expired',
            'refund', 'partial_refund', 'chargeback', 'partial_chargeback' => 'refunded',
            default => null,
        };
    }
}
