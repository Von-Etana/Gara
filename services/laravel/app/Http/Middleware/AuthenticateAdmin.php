<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminName = config('gara.admin_name');

        if (! $adminName || ! config('gara.admin_hash')) {
            return redirect()->route('admin.login')->withErrors([
                'login' => 'Administrator access is not configured on this server yet.',
            ]);
        }

        if (! $request->session()->has('gara_admin') || $request->session()->get('gara_admin') !== $adminName) {
            return redirect()->guest(route('admin.login'));
        }

        return $next($request);
    }
}
