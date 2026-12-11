<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $authenticatedAt = (int) $request->session()->get('platform_admin_authenticated_at', 0);
        if ($authenticatedAt === 0 || now()->timestamp - $authenticatedAt > 7200) {
            $request->session()->forget('platform_admin_authenticated_at');

            return redirect()->route('platform-admin.index');
        }

        return $next($request);
    }
}
