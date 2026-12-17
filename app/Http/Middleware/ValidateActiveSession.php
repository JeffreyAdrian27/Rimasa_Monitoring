<?php

namespace App\Http\Middleware;

use App\Models\UserSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ValidateActiveSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $this->rejectUnauthenticated($request, 'unauthenticated');
        }

        if (! $user->is_active) {
            return $this->terminateAndReject($request, 'account_disabled');
        }

        $trackedId = $request->session()->get('user_session_id');
        $sessionId = $request->session()->getId();

        $tracked = $trackedId
            ? UserSession::where('id', $trackedId)->where('user_id', $user->id)->first()
            : UserSession::where('session_id', $sessionId)->where('user_id', $user->id)->first();

        $idleMinutes = (int) config('session.idle_timeout', 600);

        // Fail-closed: reject if tracked session record does not exist in user_sessions
        if (! $tracked) {
            return $this->terminateAndReject($request, 'expired');
        }

        $isRevoked = $tracked->revoked_at !== null;
        $isAbsoluteExpired = $tracked->expires_at && $tracked->expires_at->isPast();
        $isIdleExpired = $tracked->last_activity_at && $tracked->last_activity_at->diffInMinutes(now()) >= $idleMinutes;

        if ($isRevoked || $isAbsoluteExpired || $isIdleExpired) {
            if (! $isRevoked) {
                $tracked->update(['revoked_at' => now()]);
            }

            return $this->terminateAndReject($request, $isRevoked ? 'revoked' : 'expired');
        }

        // Update idle heartbeat only; keep absolute expires_at fixed from login time
        $tracked->update([
            'last_activity_at' => now(),
        ]);

        // Enforce mandatory password change before accessing operational APIs
        if (
            $user->must_change_password
            && ($request->is('api/*') || $request->is('files/*'))
            && ! $request->is('api/auth/me', 'api/auth/logout', 'api/auth/change-password')
        ) {
            return response()->json([
                'message' => 'Anda wajib mengganti password terlebih dahulu sebelum menggunakan sistem.',
                'must_change_password' => true,
            ], 403);
        }

        return $next($request);
    }

    private function terminateAndReject(Request $request, string $reason): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->rejectUnauthenticated($request, $reason);
    }

    private function rejectUnauthenticated(Request $request, string $reason): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => 'Sesi tidak valid atau telah berakhir. Silakan login kembali.',
                'reason' => $reason,
            ], 401);
        }

        return redirect()->route('login', ['reason' => $reason]);
    }
}
