<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !in_array($user->role, $roles, true)) {
            $allowedRoles = collect($roles)
                ->map(fn (string $role) => match ($role) {
                    'admin' => 'Admin',
                    'cashier' => 'Kasir',
                    'pelanggan' => 'Pelanggan',
                    default => $role,
                })
                ->implode(' atau ');

            abort(403, "Akses ditolak. Halaman ini hanya dapat diakses oleh {$allowedRoles}.");
        }

        return $next($request);
    }
}
