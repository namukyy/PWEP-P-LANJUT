<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\KendalaPengguna;
use App\Models\Kost;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        // Simulator peran pada bar demo. Nilai dibatasi agar tidak bisa diisi
        // sembarang string, dan hanya memengaruhi tampilan (bukan hak akses).
        $role = $request->query('as');

        if (is_string($role) && in_array($role, ['tamu', 'pengguna', 'pemilik', 'admin'], true)) {
            session(['active_role' => $role]);
        }

        // Query kost yang masih kosong
        $query = Kost::where('status', 'Tersedia');

        if ($request->filled('tipe') && $request->tipe !== 'Semua tipe') {
            $query->where('tipe', $request->tipe);
        }

        if ($request->filled('harga_max') && is_numeric($request->harga_max)) {
            $query->where('harga_per_bulan', '<=', (int)$request->harga_max);
        }

        $kosts = $query->orderBy('id', 'asc')->get();

        return view('home', compact('kosts'));
    }

    public function setRole(string $role)
    {
        if (!in_array($role, ['tamu', 'pengguna', 'pemilik', 'admin'], true)) {
            abort(404);
        }

        session(['active_role' => $role]);

        $user = auth()->user();

        if ($role === 'pemilik' && $user?->role === 'pemilik') {
            return redirect()->route('pemilik.dashboard');
        }

        if ($role === 'admin' && $user?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if (in_array($role, ['pemilik', 'admin'], true)) {
            return redirect()
                ->route('login')
                ->with('error', 'Masuk dengan akun '.($role === 'admin' ? 'admin' : 'pemilik').' untuk membuka dashboard.');
        }

        return redirect()->route('home');
    }

    public function kirimKendala(Request $request)
    {
        $validated = $request->validate([
            'nama_pelapor' => ['required', 'string', 'max:100'],
            'laporan' => ['required', 'string', 'max:1000'],
        ], [
            'nama_pelapor.required' => 'Nama pelapor wajib diisi.',
            'laporan.required' => 'Isi laporan wajib diisi.',
            'laporan.max' => 'Laporan maksimal 1000 karakter.',
        ]);

        KendalaPengguna::create([
            'nama_pelapor' => $validated['nama_pelapor'],
            'laporan' => $validated['laporan'],
            'status' => 'Baru',
        ]);

        return back()->with('success', 'Laporan kendala Anda sudah dikirim ke admin RT 07. Terima kasih!');
    }
}
