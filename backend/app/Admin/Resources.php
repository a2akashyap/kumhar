<?php

namespace App\Admin;

/** Registry of the database-driven sections managed through the generic admin CRUD. */
class Resources
{
    public const ALL = [
        Resources\HeroSlideResource::class,
        Resources\EventResource::class,
        Resources\GalleryPhotoResource::class,
        Resources\MemberResource::class,
        Resources\BusinessResource::class,
        Resources\CommitteeMemberResource::class,
        Resources\AnnouncementResource::class,
        Resources\NewsItemResource::class,
        Resources\AreaResource::class,
        Resources\PageResource::class,
    ];

    /** @return class-string<Resource> */
    public static function find(string $slug): string
    {
        foreach (self::ALL as $class) {
            if ($class::$slug === $slug) {
                return $class;
            }
        }
        abort(404);
    }

    public static function slugs(): array
    {
        return array_map(fn ($class) => $class::$slug, self::ALL);
    }
}
