<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PrivateGift
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->session()->get('gift_email'), config('gift.emails'), true)) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}
