<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Announcement;
use Illuminate\Database\Eloquent\Model;

class AnnouncementResource extends Resource
{
    public static string $slug = 'announcements';
    public static string $model = Announcement::class;
    public static string $permission = 'content.manage';
    public static string $label = 'Announcements';
    public static string $singular = 'Announcement';
    public static string $description = 'Committee notices on the Home page. The five most recent are shown.';

    public const TONES = ['' => 'Saffron (default)', 'badge-green' => 'Green', 'badge-gold' => 'Gold', 'badge-maroon' => 'Maroon', 'badge-neutral' => 'Grey'];

    public static function fields(?Model $record = null): array
    {
        return [
            ['name' => 'title', 'label' => 'Notice', 'type' => 'text', 'rules' => ['required', 'string', 'max:200'], 'full' => true],
            ['name' => 'label', 'label' => 'Badge text', 'type' => 'text', 'placeholder' => 'e.g. Important', 'rules' => ['required', 'string', 'max:30']],
            ['name' => 'tone', 'label' => 'Badge colour', 'type' => 'select', 'options' => self::TONES, 'rules' => ['nullable', 'in:' . implode(',', array_filter(array_keys(self::TONES)))]],
            ['name' => 'published_on', 'label' => 'Date', 'type' => 'date', 'rules' => ['required', 'date']],
        ];
    }

    public static function columns(): array
    {
        return [
            ['key' => 'published_on', 'label' => 'Date', 'format' => 'date'],
            ['key' => 'label', 'label' => 'Badge', 'format' => 'badge'],
            ['key' => 'title', 'label' => 'Notice'],
        ];
    }

    public static function searchable(): array
    {
        return ['title', 'label'];
    }

    public static function sorts(): array
    {
        return ['date' => 'published_on', 'title' => 'title'];
    }
}
