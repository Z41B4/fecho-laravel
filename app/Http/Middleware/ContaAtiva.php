<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ContaAtiva
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->suspenso) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->withErrors(['email' => 'Sua conta está suspensa.']);
        }

        return $next($request);
    }
}
