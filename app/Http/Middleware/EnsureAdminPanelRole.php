<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPanelRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->role || ! $user->role->isAdminPanelRole()) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman administrasi.');
        }

        return $next($request);
    }
}
