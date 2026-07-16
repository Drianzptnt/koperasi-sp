<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckUserStatus
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && Auth::user()->status === 'inactive') {
            Auth::logout();
            return response()->json([
                'message' => 'Akun Anda belum diaktifkan oleh supervisor.'
            ], 403);
        }

        return $next($request);
    }
}
