<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const SUPER_ADMIN = 'super-admin';
    public const MEMBER = 'member';

    protected $fillable = ['name', 'slug', 'description'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->slug === self::SUPER_ADMIN;
    }

    /** Whether holders of this role can sign in to the admin panel. */
    public function grantsAdminAccess(): bool
    {
        return $this->isSuperAdmin() || $this->permissions->contains('slug', 'admin.access');
    }

    public static function member(): ?self
    {
        return static::where('slug', self::MEMBER)->first();
    }
}
