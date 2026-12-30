<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use App\Models\Booking;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\Payment;
use App\Models\PaymentLog;
use App\Models\PengajuanMitra;
use App\Models\KendalaPengguna;
use App\Models\User;
use App\Services\MidtransService;

class AdminController extends Controller
{
    /**
     * Booking yang DP-nya masih berstatus paid tetapi perlu dikembalikan:
     * ditolak pemilik, atau pembayaran telat masuk setelah booking kedaluwarsa/dibatalkan.
     */
    private const REFUNDABLE_BOOKING_STATUSES = [
        Booking::STATUS_REJECTED,
        Booking::STATUS_EXPIRED,
        Booking::STATUS_CANCELLED,
    ];

    public function index()
    {
        // Dashboard hanya untuk admin yang sudah masuk
        // (middleware auth + role:admin pada route GET /admin).
        $kostTerdaftar = Kost::count();
        $pengajuan = PengajuanMitra::latest()->get();
        $menungguVerifikasi = $pengajuan->where('status', 'Menunggu')->count();
        $totalPengguna = User::where('role', 'pengguna')->count();
        $kendala = KendalaPengguna::latest()->get();
        $kendalaMasuk = $kendala->where('status', 'Baru')->count();

        $payments = Payment::with(['booking.kost', 'booking.kamar'])->latest('id')->get();
        $refundMenunggu = $payments->filter(
            fn (Payment $payment) => $payment->status === Payment::STATUS_PAID
                && in_array($payment->booking?->status, self::REFUNDABLE_BOOKING_STATUSES, true)
        )->count();

        return view('admin.dashboard', compact(
            'kostTerdaftar', 'menungguVerifikasi', 'totalPengguna', 'kendalaMasuk',
            'pengajuan', 'kendala', 'payments', 'refundMenunggu'
        ));
    }

    public function setujuiPengajuan($id)
    {
        $item = PengajuanMitra::findOrFail($id);

        // Cegah pemrosesan ganda: satu pengajuan hanya boleh disetujui sekali.
        if ($item->status !== 'Menunggu') {
            return redirect()->back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        // Jangan menimpa kost yang sudah terdaftar dan sudah punya pemilik.
        $kostSudahPunyaPemilik = Kost::where('nama_kost', $item->nama_kost)
            ->whereNotNull('user_id')
            ->exists();

        if ($kostSudahPunyaPemilik) {
            return redirect()->back()->with(
                'error',
                "Kost \"{$item->nama_kost}\" sudah terdaftar dan sudah memiliki pemilik. Ubah nama kost pada pengajuan atau tolak pengajuan ini."
            );
        }

        // Email yang sudah dipakai akun non-pemilik tidak boleh otomatis diubah role-nya.
        $owner = null;

        if ($item->email) {
            $owner = User::where('email', $item->email)->first();

            if ($owner && $owner->role !== 'pemilik') {
                return redirect()->back()->with(
                    'error',
                    "Email {$item->email} sudah terdaftar sebagai {$owner->role}. Gunakan email lain atau ubah role akun tersebut secara manual sebelum menyetujui."
                );
            }
        }

        $generatedPassword = null;
        $ownerEmail = $owner?->email ?? $item->email;

        // Kunci per nama kost agar dua pengajuan dengan nama kost yang sama
        // tidak membuat data kost ganda saat disetujui bersamaan.
        $lock = Cache::lock('setujui-pengajuan:'.sha1((string) $item->nama_kost), 10);

        try {
            $lock->block(5);
        } catch (LockTimeoutException) {
            return redirect()->back()->with(
                'error',
                'Pengajuan lain dengan nama kost yang sama sedang diproses. Coba lagi beberapa saat lagi.'
            );
        }

        try {
            DB::transaction(function () use (&$item, &$generatedPassword, &$ownerEmail, &$owner) {
                // Kunci baris pengajuan agar klik ganda tidak memproses dua kali.
                $item = PengajuanMitra::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

                if ($item->status !== 'Menunggu') {
                    throw new \RuntimeException('Pengajuan ini sudah diproses sebelumnya.');
                }

                if ($item->email) {
                    // Cek ulang akun di dalam transaksi: pengajuan lain dengan
                    // email sama bisa saja baru saja membuat akun tersebut.
                    $ownerLama = User::query()
                        ->where('email', $item->email)
                        ->lockForUpdate()
                        ->first();

                    if ($ownerLama && $ownerLama->role !== 'pemilik') {
                        throw new \RuntimeException(
                            "Email {$item->email} sudah terdaftar sebagai {$ownerLama->role}. Gunakan email lain atau ubah role akun tersebut secara manual sebelum menyetujui."
                        );
                    }

                    $owner = $ownerLama;
                }

                if ($item->email && !$owner) {
                    $generatedPassword = Str::password(10);

                    $owner = User::create([
                        'name' => $item->nama_pemilik,
                        'email' => $item->email,
                        'password' => Hash::make($generatedPassword),
                        'role' => 'pemilik',
                    ]);
                }

                // Kunci semua kost dengan nama yang sama, lalu cek ulang di
                // dalam transaksi agar tidak terjadi duplikasi.
                $kostDenganNamaSama = Kost::query()
                    ->where('nama_kost', $item->nama_kost)
                    ->lockForUpdate()
                    ->get();

                if ($kostDenganNamaSama->contains(fn (Kost $kost) => $kost->user_id !== null)) {
                    throw new \RuntimeException(
                        "Kost \"{$item->nama_kost}\" sudah memiliki pemilik. Pengajuan tidak dapat disetujui."
                    );
                }

                $kost = $kostDenganNamaSama->firstWhere('user_id', null);

                $payload = [
                    'user_id' => $owner?->id,
                    'tipe' => $item->tipe ?: 'Putra',
                    'alamat' => $item->alamat.', RT 07 Trini, Sinduadi, Sleman',
                    'area' => 'RT 07 Trini',
                    'jarak_kampus' => 'Dekat Kampus UTY / Balai Warga',
                    'harga_per_bulan' => $item->harga_per_bulan ?: 750000,
                    'status' => 'Tersedia',
                    'terverifikasi_rt' => true,
                    'nama_pemilik' => $item->nama_pemilik,
                    'whatsapp_pemilik' => $item->whatsapp,
                    'deskripsi' => "Kost baru milik {$item->nama_pemilik} telah disetujui pengurus RT 07 Trini.",
                    'fasilitas' => 'WiFi, Listrik, Kasur, Lemari, Parkir Motor',
                    'icon_emoji' => '🏡',
                    'bg_color' => '#e0f2fe',
                ];

                if ($kost) {
                    // Lengkapi data kost lama yang belum punya pemilik.
                    $kost->fill($payload)->save();
                } else {
                    $kost = Kost::create($payload + [
                        'nama_kost' => $item->nama_kost,
                        'rating' => 4.5,
                    ]);
                }

                // Tambah kamar sampai jumlah yang diajukan tanpa menabrak kode yang sudah ada.
                $target = max(1, (int) $item->jumlah_kamar);
                $existingCodes = $kost->kamars()->pluck('kode_kamar')->all();
                $currentCount = count($existingCodes);

                for ($i = 1; $currentCount < $target; $i++) {
                    $code = 'K'.$i;

                    if (in_array($code, $existingCodes, true)) {
                        continue;
                    }

                    Kamar::create([
                        'kost_id' => $kost->id,
                        'kode_kamar' => $code,
                        'harga' => $kost->harga_per_bulan,
                        'status' => 'Tersedia',
                    ]);

                    $existingCodes[] = $code;
                    $currentCount++;
                }

                $kost->syncStatusFromKamars();

                $item->status = 'Disetujui';
                $item->save();

                if ($owner) {
                    $ownerEmail = $owner->email;
                }
            });
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) !== '23000') {
                throw $e;
            }

            return redirect()->back()->with(
                'error',
                'Data pengajuan bentrok dengan data lain yang baru saja dibuat. Periksa kembali lalu coba lagi.'
            );
        } finally {
            $lock->release();
        }

        $message = "Pengajuan dari {$item->nama_pemilik} ({$item->nama_kost}) berhasil disetujui dan diproses ke daftar kost!";

        if ($generatedPassword) {
            $message .= " Akun pemilik dibuat dengan email {$ownerEmail} dan kata sandi sementara: {$generatedPassword}.";
        } elseif (!$item->email) {
            $message .= ' Email pemilik belum diisi, jadi akun pemilik belum dibuat.';
        } elseif ($owner) {
            $message .= " Pengajuan dihubungkan ke akun pemilik {$ownerEmail}.";
        }

        return redirect()->back()->with('success', $message);
    }

    public function tolakPengajuan($id)
    {
        try {
            $item = DB::transaction(function () use ($id) {
                // Kunci baris agar tidak balapan dengan proses persetujuan.
                $item = PengajuanMitra::query()->whereKey($id)->lockForUpdate()->firstOrFail();

                if ($item->status !== 'Menunggu') {
                    throw new RuntimeException('Pengajuan ini sudah diproses sebelumnya.');
                }

                $item->status = 'Ditolak';
                $item->save();

                return $item;
            });
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', "Pengajuan {$item->nama_kost} telah ditolak.");
    }

    /**
     * Proses refund DP via Midtrans untuk booking yang ditolak pemilik.
     */
    public function refundPayment(Payment $payment, MidtransService $midtransService)
    {
        try {
            $kodeBooking = DB::transaction(function () use ($payment, $midtransService) {
                $lockedPayment = Payment::query()
                    ->whereKey($payment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedPayment->status !== Payment::STATUS_PAID) {
                    throw new RuntimeException('Refund hanya bisa diproses untuk pembayaran berstatus paid.');
                }

                $lockedBooking = Booking::query()
                    ->whereKey($lockedPayment->booking_id)
                    ->lockForUpdate()
                    ->first();

                if (!$lockedBooking) {
                    throw new RuntimeException('Booking untuk pembayaran ini tidak ditemukan.');
                }

                if (!in_array($lockedBooking->status, self::REFUNDABLE_BOOKING_STATUSES, true)) {
                    throw new RuntimeException('Refund hanya diproses untuk booking yang ditolak pemilik atau pembayaran yang masuk setelah booking kedaluwarsa/dibatalkan.');
                }

                $alasan = match ($lockedBooking->status) {
                    Booking::STATUS_REJECTED => "Pemilik menolak booking {$lockedBooking->kode_booking}",
                    Booking::STATUS_EXPIRED => "Pembayaran masuk setelah booking {$lockedBooking->kode_booking} kedaluwarsa",
                    default => "Pembayaran masuk setelah booking {$lockedBooking->kode_booking} dibatalkan",
                };

                // Panggil API refund saat baris payment & booking terkunci agar
                // permintaan ganda menunggu dan tidak memicu refund dua kali.
                $response = $midtransService->refund($lockedPayment, $alasan);

                $raw = is_array($lockedPayment->raw_payload) ? $lockedPayment->raw_payload : [];
                $raw['refund_response'] = $response;
                $lockedPayment->raw_payload = $raw;
                $lockedPayment->status = Payment::STATUS_REFUNDED;
                $lockedPayment->save();

                $lockedBooking->status = Booking::STATUS_REFUNDED;
                $lockedBooking->save();

                // Kamar tidak perlu dilepas lagi di sini: booking rejected/expired/
                // cancelled sudah melepas kamarnya saat bertransisi. Memanggil
                // releaseKamar ulang bisa menimpa status Penuh yang baru saja
                // ditandai manual oleh pemilik.

                PaymentLog::create([
                    'payment_id' => $lockedPayment->id,
                    'event' => 'refund.processed',
                    'signature_valid' => true,
                    'payload' => json_encode($response, JSON_UNESCAPED_UNICODE),
                ]);

                return $lockedBooking->kode_booking;
            });
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', "Refund booking {$kodeBooking} berhasil diproses.");
    }
}
