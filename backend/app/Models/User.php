<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    /**
     * role_id and is_active are deliberately not fillable: they are only ever
     * set explicitly by the admin panel, so no API payload can change them.
     */
    protected $fillable = ['name', 'mobile', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_registrations')->withTimestamps();
    }

    public function scopeAdmins(Builder $query): Builder
    {
        return $query->whereHas('role', fn ($r) => $r->where('slug', Role::SUPER_ADMIN)
            ->orWhereHas('permissions', fn ($p) => $p->where('slug', 'admin.access')));
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->isSuperAdmin() ?? false;
    }

    public function hasPermission(string $slug): bool
    {
        if (! $this->is_active || ! $this->role) {
            return false;
        }

        return $this->isSuperAdmin() || $this->role->permissions->contains('slug', $slug);
    }

    public function canAccessAdmin(): bool
    {
        return $this->hasPermission('admin.access');
    }
}
