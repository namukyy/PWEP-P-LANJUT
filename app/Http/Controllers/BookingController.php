<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Kamar;
use App\Services\BookingService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly MidtransService $midtransService,
    ) {
    }

    public function index(Request $request)
    {
        $bookings = Booking::with(['kost', 'kamar', 'payments'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        // Pastikan booking yang sudah lewat batas waktu tidak tampil sebagai pending.
        foreach ($bookings as $booking) {
            if ($booking->status === Booking::STATUS_PENDING_PAYMENT) {
                $this->bookingService->expireBookingIfDue($booking);
            }
        }

        $bookings = Booking::with(['kost', 'kamar', 'payments'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        return view('booking.index', compact('bookings'));
    }

    public function create(Kamar $kamar)
    {
        $kamar->load('kost');

        if ($kamar->status !== Kamar::STATUS_TERSEDIA) {
            return redirect()
                ->route('kost.show', $kamar->kost_id)
                ->with('error', 'Kamar '.$kamar->kode_kamar.' sudah tidak tersedia untuk dibooking.');
        }

        return view('booking.create', compact('kamar'));
    }

    public function store(Request $request)
    {
        $maxDurasi = max(1, (int) config('booking.max_duration_months', 12));

        $validated = $request->validate([
            'kamar_id' => ['required', 'integer', Rule::exists('kamar', 'id')],
            'nama_penyewa' => ['required', 'string', 'max:100'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],
            'tanggal_masuk' => ['required', 'date', 'after_or_equal:today'],
            'durasi_bulan' => ['required', 'integer', 'min:1', 'max:'.$maxDurasi],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'kamar_id.exists' => 'Kamar yang dipilih tidak ditemukan.',
            'nama_penyewa.required' => 'Nama penyewa wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'tanggal_masuk.after_or_equal' => 'Tanggal masuk tidak boleh tanggal yang sudah lewat.',
            'durasi_bulan.required' => 'Durasi sewa wajib diisi.',
            'durasi_bulan.min' => 'Durasi sewa minimal 1 bulan.',
            'durasi_bulan.max' => "Durasi sewa maksimal {$maxDurasi} bulan.",
        ]);

        $kamar = Kamar::with('kost')->findOrFail($validated['kamar_id']);

        try {
            $booking = $this->bookingService->buatBooking($request->user(), $kamar, $validated);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $payment = $booking->payments->first();

        try {
            $snap = $this->midtransService->createSnapTransaction($booking, $payment);

            $raw = is_array($payment->raw_payload) ? $payment->raw_payload : [];
            $raw['snap'] = $snap;
            $payment->raw_payload = $raw;
            $payment->save();
        } catch (RuntimeException $e) {
            $this->bookingService->batalkanKarenaGagalBayar($booking);

            return redirect()
                ->route('kost.show', $booking->kost_id)
                ->with('error', 'Gagal membuat transaksi pembayaran: '.$e->getMessage());
        }

        return redirect()
            ->route('booking.show', $booking)
            ->with('success', 'Booking berhasil dibuat. Selesaikan pembayaran DP sebelum batas waktu.');
    }

    public function show(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403, 'Booking ini bukan milik Anda.');

        $this->bookingService->expireBookingIfDue($booking);

        $booking->refresh()->load(['kost', 'kamar', 'payments.logs']);

        $payment = $booking->payments()->latest('id')->first();

        $snapToken = data_get($payment?->raw_payload, 'snap.token');
        $snapRedirectUrl = data_get($payment?->raw_payload, 'snap.redirect_url');

        // Token Snap belum tersimpan (mis. permintaan pertama sempat gagal di
        // tengah jalan): coba minta ulang agar halaman tidak mentok di pesan
        // "Token pembayaran belum tersedia".
        if (
            $booking->status === Booking::STATUS_PENDING_PAYMENT
            && $payment
            && $payment->status === \App\Models\Payment::STATUS_PENDING
            && !$snapToken
        ) {
            try {
                $snap = $this->midtransService->createSnapTransaction($booking, $payment);

                $raw = is_array($payment->raw_payload) ? $payment->raw_payload : [];
                $raw['snap'] = $snap;
                $payment->raw_payload = $raw;
                $payment->save();

                $snapToken = $snap['token'] ?? null;
                $snapRedirectUrl = $snap['redirect_url'] ?? null;
            } catch (RuntimeException $e) {
                session()->now('error', 'Gagal memuat token pembayaran: '.$e->getMessage());
            }
        }

        $sisaPembayaran = max(0, (int) $booking->harga_sewa - (int) $booking->nominal_dp);

        return view('booking.show', compact(
            'booking',
            'payment',
            'snapToken',
            'snapRedirectUrl',
            'sisaPembayaran'
        ));
    }
}
