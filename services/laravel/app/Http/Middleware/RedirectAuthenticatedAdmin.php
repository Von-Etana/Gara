<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectAuthenticatedAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminName = config('gara.admin_name');

        if ($adminName && config('gara.admin_hash') && $request->session()->get('gara_admin') === $adminName) {
            return redirect()->route('admin.dashboard');
        }

        return $next($request);
    }
}
