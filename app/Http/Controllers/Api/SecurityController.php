<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Page;
use App\Models\User;
use App\Models\UserPagePermission;
use App\Models\UserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SecurityController extends Controller
{
    public function users(): JsonResponse
    {
        $users = User::with('pagePermissions.page')->orderBy('id')->get();
        $pages = Page::orderBy('sort_order')->get();

        return response()->json([
            'users' => $users->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'role_type' => $u->role_type,
                'is_active' => $u->is_active,
                'permissions' => $u->resolvedPermissions(),
            ]),
            'pages' => $pages,
        ]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $passwordStrengthRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if (! preg_match('/[A-Z]/', (string) $value) || ! preg_match('/[a-z]/', (string) $value)) {
                $fail('Password harus mengandung minimal 1 huruf besar dan 1 huruf kecil.');
            }
            if (! preg_match('/[0-9]/', (string) $value)) {
                $fail('Password harus mengandung minimal 1 angka.');
            }
        };

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:200', $passwordStrengthRule],
            'role_type' => ['nullable', Rule::in(['admin', 'pegawai', 'input', 'acc', 'input_acc'])],
        ], [
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'username' => strtolower($data['username']),
            'password' => Hash::make($data['password']),
            'role_type' => $data['role_type'] ?? 'pegawai',
            'is_active' => true,
            'must_change_password' => true,
        ]);

        AuditLog::record('create_user', 'pengaturan', 'User', (string) $user->id, null, [
            'username' => $user->username,
            'role_type' => $user->role_type,
        ]);

        return response()->json(['message' => 'User berhasil dibuat.', 'user' => $user], 201);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $passwordStrengthRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }
            if (! preg_match('/[A-Z]/', (string) $value) || ! preg_match('/[a-z]/', (string) $value)) {
                $fail('Password harus mengandung minimal 1 huruf besar dan 1 huruf kecil.');
            }
            if (! preg_match('/[0-9]/', (string) $value)) {
                $fail('Password harus mengandung minimal 1 angka.');
            }
        };

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'username' => ['sometimes', 'required', 'string', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'role_type' => ['sometimes', Rule::in(['admin', 'pegawai', 'input', 'acc', 'input_acc'])],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'max:200', $passwordStrengthRule],
        ], [
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $isSelf = $request->user() && $request->user()->id === $user->id;
        if ($isSelf) {
            if (array_key_exists('is_active', $data) && ! (bool) $data['is_active']) {
                return response()->json(['message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.'], 422);
            }
            if (isset($data['role_type']) && $user->isAdmin() && $data['role_type'] !== 'admin') {
                return response()->json(['message' => 'Anda tidak dapat menurunkan role Admin pada akun Anda sendiri.'], 422);
            }
        }

        $old = [
            'name' => $user->name,
            'username' => $user->username,
            'role_type' => $user->role_type,
            'is_active' => $user->is_active,
        ];

        $roleChanged = isset($data['role_type']) && $data['role_type'] !== $user->role_type;

        if (isset($data['name'])) {
            $user->name = trim($data['name']);
        }
        if (isset($data['username'])) {
            $user->username = strtolower(trim($data['username']));
        }
        if (isset($data['role_type'])) {
            $user->role_type = $data['role_type'];
        }
        if (array_key_exists('is_active', $data)) {
            $user->is_active = (bool) $data['is_active'];
        }
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            if (! $isSelf) {
                $user->must_change_password = true;
            }
        }
        $user->save();

        // Force logout all sessions if deactivated, password reset, or role changed
        if (! $user->is_active || ! empty($data['password']) || $roleChanged) {
            $this->revokeAllUserSessions($user->id);
        }

        AuditLog::record('update_user', 'pengaturan', 'User', (string) $user->id, $old, [
            'name' => $user->name,
            'username' => $user->username,
            'role_type' => $user->role_type,
            'is_active' => $user->is_active,
            'password_changed' => ! empty($data['password']),
        ]);

        return response()->json(['message' => 'Data user diperbarui.']);
    }

    public function updatePermissions(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*.page_id' => ['required', 'exists:pages,id'],
            'permissions.*.can_view' => ['required', 'boolean'],
            'permissions.*.can_create' => ['required', 'boolean'],
            'permissions.*.can_edit' => ['required', 'boolean'],
            'permissions.*.can_delete' => ['required', 'boolean'],
            'permissions.*.can_approve' => ['required', 'boolean'],
        ]);

        $oldSnapshot = $user->resolvedPermissions();

        foreach ($data['permissions'] as $item) {
            $canApprove = (bool) $item['can_approve'];
            $anyAction = $item['can_create'] || $item['can_edit'] || $item['can_delete'] || $canApprove;

            UserPagePermission::updateOrCreate(
                ['user_id' => $user->id, 'page_id' => $item['page_id']],
                [
                    'can_view' => (bool) ($item['can_view'] || $anyAction),
                    'can_create' => (bool) $item['can_create'],
                    'can_edit' => (bool) $item['can_edit'],
                    'can_delete' => (bool) $item['can_delete'],
                    'can_approve' => $canApprove,
                ]
            );
        }

        $newSnapshot = $user->fresh()->resolvedPermissions();

        // Revoke active sessions if any previously granted permission was revoked
        $permissionRevoked = false;
        foreach ($oldSnapshot as $pageKey => $oldPerm) {
            $newPerm = $newSnapshot[$pageKey] ?? [];
            foreach (['can_view', 'can_create', 'can_edit', 'can_delete', 'can_approve'] as $flag) {
                if (! empty($oldPerm[$flag]) && empty($newPerm[$flag])) {
                    $permissionRevoked = true;
                    break 2;
                }
            }
        }
        if ($permissionRevoked && (! $request->user() || $request->user()->id !== $user->id)) {
            $this->revokeAllUserSessions($user->id);
        }

        AuditLog::record(
            'update_permissions',
            'hak_akses',
            'User',
            (string) $user->id,
            ['summary' => count($oldSnapshot) . ' pages'],
            [
                'updated_by' => $request->user()->username,
                'target_user' => $user->username,
                'sessions_revoked' => $permissionRevoked,
            ]
        );

        return response()->json([
            'message' => $permissionRevoked
                ? 'Hak akses halaman berhasil disimpan. Sesi aktif user telah diputus.'
                : 'Hak akses halaman berhasil disimpan.',
            'permissions' => $newSnapshot,
        ]);
    }

    public function sessions(Request $request): JsonResponse
    {
        $currentId = $request->session()->getId();

        $sessions = UserSession::with('user:id,name,username,role_type')
            ->orderByDesc('last_activity_at')
            ->limit(100)
            ->get()
            ->map(fn (UserSession $s) => [
                'id' => $s->id,
                'session_id_masked' => substr($s->session_id, 0, 8) . '••••',
                'is_current' => $s->session_id === $currentId,
                'user' => $s->user,
                'ip_address' => $s->ip_address,
                'user_agent' => $s->user_agent,
                'last_activity_at' => $s->last_activity_at?->toIso8601String(),
                'expires_at' => $s->expires_at?->toIso8601String(),
                'revoked_at' => $s->revoked_at?->toIso8601String(),
                'is_active' => $s->revoked_at === null && (! $s->expires_at || $s->expires_at->isFuture()),
            ]);

        return response()->json(['sessions' => $sessions]);
    }

    public function revokeSession(UserSession $userSession): JsonResponse
    {
        $userSession->update(['revoked_at' => now()]);
        DB::table('sessions')->where('id', $userSession->session_id)->delete();

        AuditLog::record('force_logout', 'keamanan', 'UserSession', (string) $userSession->id, null, [
            'target_user_id' => $userSession->user_id,
            'ip_address' => $userSession->ip_address,
        ]);

        return response()->json(['message' => 'Sesi berhasil diputus (force logout).']);
    }

    public function auditLogs(): JsonResponse
    {
        $logs = AuditLog::with('user:id,name,username')
            ->orderByDesc('created_at')
            ->limit(150)
            ->get();

        return response()->json(['logs' => $logs]);
    }

    private function revokeAllUserSessions(int $userId): void
    {
        $sessionIds = UserSession::where('user_id', $userId)
            ->whereNull('revoked_at')
            ->pluck('session_id');

        UserSession::where('user_id', $userId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        if ($sessionIds->isNotEmpty()) {
            DB::table('sessions')->whereIn('id', $sessionIds)->delete();
        }
    }
}
