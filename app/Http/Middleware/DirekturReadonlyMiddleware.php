<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DirekturReadonlyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role?->NAMA_ROLE === 'direktur' && ! $request->isMethodSafe()) {
            abort(403, 'Akun direktur hanya bisa melihat data.');
        }

        return $next($request);
    }
}
