<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPagePermission
{
    public function handle(Request $request, Closure $next, string $pageKey, string $action = 'view'): Response
    {
        $user = $request->user();
        $keys = explode('|', $pageKey);
        $allowed = false;

        if ($user) {
            foreach ($keys as $key) {
                if ($user->hasPagePermission(trim($key), $action)) {
                    $allowed = true;
                    break;
                }
            }
        }

        if (! $allowed) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Anda tidak memiliki hak akses untuk tindakan ini.',
                ], 403);
            }

            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
