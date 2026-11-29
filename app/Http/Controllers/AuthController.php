<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $role = $request->input('role', 'pengguna');

        session(['active_role' => $role]);
        session(['user_email' => $request->input('email', 'user@trini.ac.id')]);

        if ($role === 'pemilik') {
            return redirect()->route('pemilik.dashboard')->with('success', 'Selamat datang kembali, Pemilik Kost!');
        } elseif ($role === 'admin') {
            return redirect()->route('admin.dashboard')->with('success', 'Selamat datang kembali, Administrator RT 07!');
        }

        return redirect()->route('home')->with('success', 'Berhasil masuk ke Kosdedor!');
    }

    public function logout()
    {
        session()->forget(['active_role', 'user_email']);
        return redirect()->route('home')->with('success', 'Anda telah keluar.');
    }
}
