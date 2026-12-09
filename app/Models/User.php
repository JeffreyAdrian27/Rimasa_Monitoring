<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role_type',
        'is_active',
        'must_change_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role_type === 'admin';
    }

    public function canBeApprover(): bool
    {
        return $this->is_active;
    }

    public function pagePermissions(): HasMany
    {
        return $this->hasMany(UserPagePermission::class);
    }

    public function activeSessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    public function hasPagePermission(string $pageKey, string $action = 'view'): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        $columnMap = [
            'view' => 'can_view',
            'create' => 'can_create',
            'edit' => 'can_edit',
            'delete' => 'can_delete',
            'approve' => 'can_approve',
        ];

        $column = $columnMap[$action] ?? 'can_view';

        if ($action === 'approve' && ! $this->canBeApprover()) {
            return false;
        }

        return $this->pagePermissions()
            ->whereHas('page', fn ($q) => $q->where('key', $pageKey))
            ->where($column, true)
            ->exists();
    }

    public function resolvedPermissions(): array
    {
        $pages = Page::orderBy('sort_order')->get();

        if ($this->isAdmin()) {
            return $pages->mapWithKeys(fn (Page $p) => [
                $p->key => [
                    'page_id' => $p->id,
                    'key' => $p->key,
                    'name' => $p->name,
                    'group_name' => $p->group_name,
                    'route_path' => $p->route_path,
                    'can_view' => true,
                    'can_create' => true,
                    'can_edit' => true,
                    'can_delete' => true,
                    'can_approve' => true,
                ],
            ])->all();
        }

        $assigned = $this->pagePermissions()->with('page')->get()->keyBy('page_id');
        $result = [];

        foreach ($pages as $p) {
            $perm = $assigned->get($p->id);
            $result[$p->key] = [
                'page_id' => $p->id,
                'key' => $p->key,
                'name' => $p->name,
                'group_name' => $p->group_name,
                'route_path' => $p->route_path,
                'can_view' => (bool) ($perm?->can_view ?? false),
                'can_create' => (bool) ($perm?->can_create ?? false),
                'can_edit' => (bool) ($perm?->can_edit ?? false),
                'can_delete' => (bool) ($perm?->can_delete ?? false),
                'can_approve' => $this->canBeApprover() && (bool) ($perm?->can_approve ?? false),
            ];
        }

        return $result;
    }
}
