<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Batasi akses hanya untuk pengguna yang sudah login dengan peran tertentu.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()
                ->route('login')
                ->with('error', 'Silakan masuk terlebih dahulu untuk melakukan aksi ini.');
        }

        if (!in_array($user->role, $roles, true)) {
            abort(403, 'Akun Anda tidak memiliki hak akses untuk aksi ini.');
        }

        return $next($request);
    }
}
