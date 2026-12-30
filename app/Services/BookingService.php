<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Kamar;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookingService
{
    /**
     * Buat booking pending_payment dan kunci kamar menjadi Dipesan.
     *
     * Semua nominal (harga sewa & DP) dihitung di server. Kamar dikunci
     * dengan lockForUpdate agar dua pengguna tidak memesan kamar yang sama.
     */
    public function buatBooking(User $user, Kamar $kamar, array $data): Booking
    {
        $percobaan = 0;

        while (true) {
            try {
                return DB::transaction(function () use ($user, $kamar, $data) {
                    $kamarTerkunci = Kamar::query()
                        ->whereKey($kamar->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($kamarTerkunci->status !== Kamar::STATUS_TERSEDIA) {
                        throw new RuntimeException('Kamar sudah tidak tersedia. Silakan pilih kamar lain.');
                    }

                    $durasi = (int) $data['durasi_bulan'];
                    $hargaSewa = (int) $kamarTerkunci->harga * $durasi;
                    $dpPersen = max(1, min(100, (int) config('booking.dp_percent', 20)));
                    $nominalDp = (int) round($hargaSewa * $dpPersen / 100);
                    $expiryMinutes = max(1, (int) config('booking.payment_expiry_minutes', 30));
                    $kodeBooking = $this->generateKodeBooking();

                    $booking = Booking::create([
                        'kode_booking' => $kodeBooking,
                        'user_id' => $user->id,
                        'kost_id' => $kamarTerkunci->kost_id,
                        'kamar_id' => $kamarTerkunci->id,
                        'nama_penyewa' => $data['nama_penyewa'],
                        'whatsapp' => $data['whatsapp'],
                        'email' => $data['email'],
                        'tanggal_masuk' => $data['tanggal_masuk'],
                        'durasi_bulan' => $durasi,
                        'harga_sewa' => $hargaSewa,
                        'nominal_dp' => $nominalDp,
                        'status' => Booking::STATUS_PENDING_PAYMENT,
                        'expires_at' => now()->addMinutes($expiryMinutes),
                        'catatan' => $data['catatan'] ?? null,
                    ]);

                    $booking->payments()->create([
                        'provider' => 'midtrans',
                        'order_id' => $kodeBooking.'-1',
                        'amount' => $nominalDp,
                        'status' => Payment::STATUS_PENDING,
                    ]);

                    $kamarTerkunci->status = Kamar::STATUS_DIPESAN;
                    $kamarTerkunci->save();
                    $kamarTerkunci->kost?->syncStatusFromKamars();

                    return $booking->load(['kost', 'kamar', 'payments']);
                });
            } catch (QueryException $e) {
                $percobaan++;

                // Saat belum ada booking hari ini, dua permintaan bersamaan
                // bisa menghitung kode yang sama. Unique index menjadi
                // pengaman terakhir; ulangi transaksi dengan kode berikutnya.
                if ($percobaan >= 3 || !$this->isDuplicateKey($e)) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Batalkan booking baru jika permintaan token Snap ke Midtrans gagal.
     */
    public function batalkanKarenaGagalBayar(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->first();

            if (!$locked || $locked->status !== Booking::STATUS_PENDING_PAYMENT) {
                return;
            }

            $locked->status = Booking::STATUS_CANCELLED;
            $locked->save();

            $locked->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update(['status' => Payment::STATUS_FAILED]);

            $kamar = Kamar::query()->whereKey($locked->kamar_id)->lockForUpdate()->first();
            $this->releaseKamar($kamar, $locked->id);
        });
    }

    /**
     * Booking pending_payment yang melewati batas waktu menjadi expired,
     * payment pending menjadi expired, dan kamar kembali Tersedia.
     */
    public function expireUnpaidBookings(): int
    {
        $ids = Booking::query()
            ->where('status', Booking::STATUS_PENDING_PAYMENT)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->pluck('id');

        $processed = 0;

        foreach ($ids as $id) {
            $changed = DB::transaction(function () use ($id) {
                $booking = Booking::query()->whereKey($id)->lockForUpdate()->first();

                if (
                    !$booking
                    || $booking->status !== Booking::STATUS_PENDING_PAYMENT
                    || !$booking->expires_at
                    || $booking->expires_at->isFuture()
                ) {
                    return false;
                }

                $booking->status = Booking::STATUS_EXPIRED;
                $booking->save();

                $booking->payments()
                    ->where('status', Payment::STATUS_PENDING)
                    ->update(['status' => Payment::STATUS_EXPIRED]);

                $kamar = Kamar::query()->whereKey($booking->kamar_id)->lockForUpdate()->first();
                $this->releaseKamar($kamar, $booking->id);

                return true;
            });

            if ($changed) {
                $processed++;
            }
        }

        return $processed;
    }

    /**
     * Cek satu booking (dipakai saat halaman status dibuka agar tampilan
     * langsung benar walau scheduler belum sempat berjalan).
     */
    public function expireBookingIfDue(Booking $booking): bool
    {
        if (
            $booking->status !== Booking::STATUS_PENDING_PAYMENT
            || !$booking->expires_at
            || $booking->expires_at->isFuture()
        ) {
            return false;
        }

        $changed = DB::transaction(function () use ($booking) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->first();

            if (
                !$locked
                || $locked->status !== Booking::STATUS_PENDING_PAYMENT
                || !$locked->expires_at
                || $locked->expires_at->isFuture()
            ) {
                return false;
            }

            $locked->status = Booking::STATUS_EXPIRED;
            $locked->save();

            $locked->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update(['status' => Payment::STATUS_EXPIRED]);

            $kamar = Kamar::query()->whereKey($locked->kamar_id)->lockForUpdate()->first();
            $this->releaseKamar($kamar, $locked->id);

            return true;
        });

        if ($changed) {
            $booking->refresh();
        }

        return $changed;
    }

    /**
     * Lepaskan kamar menjadi Tersedia dan selaraskan status kost.
     *
     * Kamar hanya dilepas jika tidak ada booking aktif lain di kamar yang
     * sama. Tanpa penjagaan ini, booking lama yang kedaluwarsa/refund bisa
     * melepas kamar yang sedang dipakai booking baru.
     *
     * @param  int|null  $exceptBookingId  Booking yang sedang diproses
     *                                     (sudah diubah ke status akhir).
     */
    public function releaseKamar(?Kamar $kamar, ?int $exceptBookingId = null): bool
    {
        if (!$kamar) {
            return false;
        }

        $adaBookingAktifLain = Booking::query()
            ->where('kamar_id', $kamar->id)
            ->whereIn('status', Booking::STATUS_AKTIF)
            ->when($exceptBookingId, fn ($query) => $query->whereKeyNot($exceptBookingId))
            ->exists();

        if ($adaBookingAktifLain) {
            return false;
        }

        if (in_array($kamar->status, [Kamar::STATUS_DIPESAN, Kamar::STATUS_PENUH], true)) {
            $kamar->status = Kamar::STATUS_TERSEDIA;
            $kamar->save();
            $kamar->kost?->syncStatusFromKamars();

            return true;
        }

        return false;
    }

    /**
     * Deteksi pelanggaran unique index lintas driver (MySQL, SQLite, PostgreSQL).
     */
    private function isDuplicateKey(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = $e->errorInfo[1] ?? null;

        return $sqlState === '23000'
            || $sqlState === '23505'
            || $driverCode === 1062
            || $driverCode === 19;
    }

    private function generateKodeBooking(): string
    {
        $prefix = 'KD-'.now()->format('Ymd').'-';
        $last = Booking::query()
            ->where('kode_booking', 'like', $prefix.'%')
            ->orderByDesc('kode_booking')
            ->lockForUpdate()
            ->value('kode_booking');

        $sequence = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;
        $code = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

        while (Booking::query()->where('kode_booking', $code)->exists()) {
            $sequence++;
            $code = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        }

        return $code;
    }
}
