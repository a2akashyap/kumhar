<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\GalleryPhoto;
use Illuminate\Database\Eloquent\Model;

class GalleryPhotoResource extends Resource
{
    public static string $slug = 'gallery';
    public static string $model = GalleryPhoto::class;
    public static string $permission = 'events.manage';
    public static string $label = 'Photo gallery';
    public static string $singular = 'Photo';
    public static string $description = 'Photos in the gallery on the Events page, in display order.';
    public static string $defaultDirection = 'asc';

    public static function fields(?Model $record = null): array
    {
        return [
            ['name' => 'title', 'label' => 'Caption', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            ['name' => 'sort_order', 'label' => 'Display order', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0', 'max:9999'], 'help' => 'Lower numbers appear first.'],
            ['name' => 'photo', 'label' => 'Photo', 'type' => 'image', 'rules' => ['required', 'string', 'max:500'], 'full' => true],
        ];
    }

    public static function columns(): array
    {
        return [
            ['key' => 'photo', 'label' => '', 'format' => 'image'],
            ['key' => 'title', 'label' => 'Caption'],
            ['key' => 'sort_order', 'label' => 'Order'],
        ];
    }

    public static function searchable(): array
    {
        return ['title'];
    }

    public static function sorts(): array
    {
        return ['order' => 'sort_order', 'caption' => 'title'];
    }
}
