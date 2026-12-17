<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $username = Str::lower(trim($validated['username']));
        $throttleKey = 'login:' . $username . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            AuditLog::record('login_locked', 'auth', 'User', $username, null, ['seconds_remaining' => $seconds], null, $request->ip());

            return response()->json([
                'message' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ], 429);
        }

        $user = User::where('username', $username)->first();

        $validCredentials = $user && $user->is_active && Hash::check($validated['password'], $user->password);

        LoginAttempt::create([
            'username' => $username,
            'ip_address' => $request->ip(),
            'success' => $validCredentials,
            'attempted_at' => now(),
        ]);

        if (! $validCredentials) {
            RateLimiter::hit($throttleKey, 900); // 15 minutes lockout window

            return response()->json([
                'message' => 'Username atau password salah.',
            ], 422);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user);
        $request->session()->regenerate();

        $absoluteMinutes = max((int) config('session.lifetime', 720), (int) config('session.idle_timeout', 600));

        $userSession = UserSession::updateOrCreate(
            ['session_id' => $request->session()->getId()],
            [
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 500),
                'last_activity_at' => now(),
                'expires_at' => now()->addMinutes($absoluteMinutes),
                'revoked_at' => null,
            ]
        );
        $request->session()->put('user_session_id', $userSession->id);

        AuditLog::record('login_success', 'auth', 'User', (string) $user->id, null, ['username' => $user->username], $user->id, $request->ip());

        return response()->json([
            'user' => $this->formatUser($user),
            'permissions' => $user->resolvedPermissions(),
            'session' => [
                'idle_timeout_minutes' => (int) config('session.idle_timeout', 600),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => $this->formatUser($user),
            'permissions' => $user->resolvedPermissions(),
            'session' => [
                'idle_timeout_minutes' => (int) config('session.idle_timeout', 600),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $sessionId = $request->session()->getId();

        if ($user) {
            UserSession::where('session_id', $sessionId)
                ->where('user_id', $user->id)
                ->update(['revoked_at' => now()]);

            AuditLog::record('logout', 'auth', 'User', (string) $user->id, null, null, $user->id, $request->ip());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Berhasil keluar dari sistem.']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => [
                'required',
                'string',
                'min:8',
                'max:200',
                'confirmed',
                'different:current_password',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! preg_match('/[A-Z]/', (string) $value) || ! preg_match('/[a-z]/', (string) $value)) {
                        $fail('Password baru harus mengandung minimal 1 huruf besar dan 1 huruf kecil.');
                    }
                    if (! preg_match('/[0-9]/', (string) $value)) {
                        $fail('Password baru harus mengandung minimal 1 angka.');
                    }
                },
            ],
        ], [
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'new_password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Password lama tidak sesuai.',
            ], 422);
        }

        $user->password = Hash::make($data['new_password']);
        $user->must_change_password = false;
        $user->save();

        // Regenerate current session ID (anti-session fixation) & sync tracked user_session
        $currentUserSessionId = $request->session()->get('user_session_id');
        $request->session()->regenerate();
        if ($currentUserSessionId) {
            UserSession::where('id', $currentUserSessionId)
                ->where('user_id', $user->id)
                ->update([
                    'session_id' => $request->session()->getId(),
                    'last_activity_at' => now(),
                ]);
        }

        // Revoke all other active sessions for this user except the current session
        UserSession::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->when($currentUserSessionId, fn ($q) => $q->where('id', '!=', $currentUserSessionId))
            ->update(['revoked_at' => now()]);

        AuditLog::record('change_password', 'auth', 'User', (string) $user->id, null, [
            'username' => $user->username,
            'self_service' => true,
        ], $user->id, $request->ip());

        return response()->json([
            'message' => 'Password berhasil diperbarui. Sesi perangkat lain telah diputus.',
            'user' => $this->formatUser($user),
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'role_type' => $user->role_type,
            'is_admin' => $user->isAdmin(),
            'can_be_approver' => $user->canBeApprover(),
            'must_change_password' => (bool) $user->must_change_password,
        ];
    }
}
