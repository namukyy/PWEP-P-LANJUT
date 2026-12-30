<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;
use App\Models\Booking;
use App\Models\Kamar;
use App\Models\Kost;
use App\Services\BookingService;

class PemilikController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
    ) {
    }

    public function index()
    {
        // Hanya pemilik yang sudah masuk yang dapat membuka dashboard ini
        // (middleware auth + role:pemilik pada route GET /pemilik).
        $kost = auth()->user()->kosts()->orderBy('id')->first();
        $user = auth()->user();

        $kamars = $kost ? $kost->kamars()->orderBy('kode_kamar')->get() : collect();
        $pesanNegos = $kost ? $kost->pesanNegos()->latest()->get() : collect();
        $bookings = $kost
            ? Booking::with(['kamar', 'user', 'payments'])->where('kost_id', $kost->id)->latest('id')->get()
            : collect();
        $pesananMenunggu = $bookings->where('status', Booking::STATUS_MENUNGGU_KONFIRMASI)->count();

        $totalKamar = $kamars->count();
        $kamarKosong = $kamars->where('status', Kamar::STATUS_TERSEDIA)->count();
        $kamarDipesan = $kamars->where('status', Kamar::STATUS_DIPESAN)->count();
        $pesanBaru = $pesanNegos->where('status', 'Baru')->count();
        $rating = $kost ? $kost->rating : 0;

        return view('pemilik.dashboard', compact(
            'kost', 'kamars', 'pesanNegos', 'bookings', 'pesananMenunggu',
            'totalKamar', 'kamarKosong', 'kamarDipesan', 'pesanBaru', 'rating'
        ));
    }

    public function toggleKamarStatus($id)
    {
        $kamar = $this->ownedKamar((int) $id);

        try {
            $statusBaru = DB::transaction(function () use ($kamar) {
                $locked = Kamar::query()->whereKey($kamar->id)->lockForUpdate()->firstOrFail();

                // Kamar yang masih terikat booking aktif tidak boleh diubah
                // manual, termasuk kamar Penuh milik booking confirmed.
                $adaBookingAktif = Booking::query()
                    ->where('kamar_id', $locked->id)
                    ->whereIn('status', Booking::STATUS_AKTIF)
                    ->exists();

                if ($adaBookingAktif) {
                    throw new RuntimeException(
                        "Kamar {$locked->kode_kamar} masih terhubung dengan booking aktif. "
                        .'Selesaikan atau tolak booking tersebut terlebih dahulu.'
                    );
                }

                $locked->status = ($locked->status === Kamar::STATUS_TERSEDIA)
                    ? Kamar::STATUS_PENUH
                    : Kamar::STATUS_TERSEDIA;
                $locked->save();

                // Status kost mengikuti ketersediaan kamarnya.
                $locked->kost?->syncStatusFromKamars();

                return $locked->status;
            });
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', "Status kamar {$kamar->kode_kamar} berhasil diperbarui menjadi {$statusBaru}!");
    }

    public function tambahKamar(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'kost_id' => ['required', Rule::exists('kost', 'id')->where(fn ($query) => $query->where('user_id', $user->id))],
            'kode_kamar' => ['required', 'string', 'max:10', Rule::unique('kamar')->where('kost_id', $request->input('kost_id'))],
            'harga' => ['required', 'integer', 'min:100000'],
        ], [
            'kost_id.exists' => 'Kost yang dipilih bukan milik akun Anda.',
            'kode_kamar.unique' => 'Kode kamar tersebut sudah dipakai di kost ini.',
        ]);

        Kamar::create([
            'kost_id' => $validated['kost_id'],
            'kode_kamar' => $validated['kode_kamar'],
            'harga' => $validated['harga'],
            'status' => Kamar::STATUS_TERSEDIA,
        ]);

        Kost::find($validated['kost_id'])?->syncStatusFromKamars();

        return redirect()->back()->with('success', "Kamar baru {$validated['kode_kamar']} berhasil ditambahkan!");
    }

    public function konfirmasiBooking($booking)
    {
        $booking = $this->ownedBooking((int) $booking);

        try {
            DB::transaction(function () use ($booking) {
                $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== Booking::STATUS_MENUNGGU_KONFIRMASI) {
                    throw new RuntimeException('Booking ini tidak sedang menunggu konfirmasi.');
                }

                $locked->status = Booking::STATUS_CONFIRMED;
                $locked->save();

                $kamar = Kamar::query()->whereKey($locked->kamar_id)->lockForUpdate()->first();
                if ($kamar) {
                    $kamar->status = Kamar::STATUS_PENUH;
                    $kamar->save();
                    $kamar->kost?->syncStatusFromKamars();
                }
            });
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with(
            'success',
            "Booking {$booking->kode_booking} dikonfirmasi. Kamar {$booking->kamar?->kode_kamar} sekarang berstatus Penuh."
        );
    }

    public function tolakBooking($booking)
    {
        $booking = $this->ownedBooking((int) $booking);
        $kamarDilepas = false;

        try {
            DB::transaction(function () use ($booking, &$kamarDilepas) {
                $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== Booking::STATUS_MENUNGGU_KONFIRMASI) {
                    throw new RuntimeException('Booking ini tidak sedang menunggu konfirmasi.');
                }

                $locked->status = Booking::STATUS_REJECTED;
                $locked->save();

                $kamar = Kamar::query()->whereKey($locked->kamar_id)->lockForUpdate()->first();
                $kamarDilepas = $this->bookingService->releaseKamar($kamar, $locked->id);
            });
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $pesanKamar = $kamarDilepas
            ? 'Kamar kembali Tersedia'
            : 'Kamar tetap dipakai booking aktif lain';

        return redirect()->back()->with(
            'success',
            "Booking {$booking->kode_booking} ditolak. {$pesanKamar} dan admin akan memproses refund DP."
        );
    }

    /**
     * Tandai booking confirmed sebagai completed saat masa sewa selesai,
     * lalu kamar kembali Tersedia.
     */
    public function selesaikanBooking($booking)
    {
        $booking = $this->ownedBooking((int) $booking);
        $kamarDilepas = false;

        try {
            DB::transaction(function () use ($booking, &$kamarDilepas) {
                $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== Booking::STATUS_CONFIRMED) {
                    throw new RuntimeException('Hanya booking berstatus confirmed yang dapat diselesaikan.');
                }

                $locked->status = Booking::STATUS_COMPLETED;
                $locked->save();

                $kamar = Kamar::query()->whereKey($locked->kamar_id)->lockForUpdate()->first();
                $kamarDilepas = $this->bookingService->releaseKamar($kamar, $locked->id);
            });
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $pesanKamar = $kamarDilepas
            ? 'Kamar kembali Tersedia'
            : 'Kamar tetap dipakai booking aktif lain';

        return redirect()->back()->with(
            'success',
            "Booking {$booking->kode_booking} ditandai selesai. {$pesanKamar}."
        );
    }

    /**
     * Pastikan kamar yang diubah benar-benar milik pemilik yang sedang login.
     */
    private function ownedKamar(int $id): Kamar
    {
        $kamar = Kamar::with('kost')->findOrFail($id);

        abort_unless(
            $kamar->kost && $kamar->kost->user_id === auth()->id(),
            403,
            'Kamar ini bukan milik akun Anda.'
        );

        return $kamar;
    }

    /**
     * Pastikan booking yang diproses benar-benar milik kost pemilik yang login.
     */
    private function ownedBooking(int $id): Booking
    {
        $booking = Booking::with(['kost', 'kamar'])->findOrFail($id);

        abort_unless(
            $booking->kost && $booking->kost->user_id === auth()->id(),
            403,
            'Booking ini bukan milik kost Anda.'
        );

        return $booking;
    }
}
