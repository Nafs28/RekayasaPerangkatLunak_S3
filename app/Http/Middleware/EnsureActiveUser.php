<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun Anda berstatus nonaktif.'], 403);
            }

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Anda berstatus nonaktif dan tidak diizinkan mengakses sistem.']);
        }

        return $next($request);
    }
}
