<?php

namespace App\Admin;

/** Photo values are either an Unsplash photo id (seeded content) or a full URL (uploads). */
class Photo
{
    public static function url(?string $value, int $width = 320): ?string
    {
        if (! $value) {
            return null;
        }
        if (preg_match('#^(https?:)?//#', $value) || str_starts_with($value, '/')) {
            return $value;
        }

        return "https://images.unsplash.com/photo-{$value}?auto=format&fit=crop&w={$width}&q=60";
    }
}
