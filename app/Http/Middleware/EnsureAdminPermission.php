<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessAdminModule($module)) {
            abort(403, 'Akun Anda tidak memiliki hak akses ke bagian ini.');
        }

        return $next($request);
    }
}
