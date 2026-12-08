<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Member extends Model
{
    protected $fillable = [
        'user_id', 'area_id', 'name', 'profession', 'profession_group', 'plan',
        'family_size', 'member_since', 'family', 'is_verified', 'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'family' => 'array',
            'is_verified' => 'boolean',
            'is_visible' => 'boolean',
        ];
    }

    /** Split the "one per line" family textarea into a clean list. */
    public static function parseFamily(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text))));
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Members shown in the public directory: verified by the committee and opted in. */
    public function scopeListed(Builder $query): Builder
    {
        return $query->where('is_verified', true)->where('is_visible', true);
    }
}
