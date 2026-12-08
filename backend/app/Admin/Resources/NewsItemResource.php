<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\NewsItem;
use Illuminate\Database\Eloquent\Model;

class NewsItemResource extends Resource
{
    public static string $slug = 'news';
    public static string $model = NewsItem::class;
    public static string $permission = 'content.manage';
    public static string $label = 'News';
    public static string $singular = 'News item';
    public static string $description = '"From the samaj" stories on the Home page. The five most recent are shown.';

    public static function fields(?Model $record = null): array
    {
        return [
            ['name' => 'title', 'label' => 'Headline', 'type' => 'text', 'rules' => ['required', 'string', 'max:200'], 'full' => true],
            ['name' => 'summary', 'label' => 'Summary', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:255'], 'full' => true],
            ['name' => 'published_on', 'label' => 'Date', 'type' => 'date', 'rules' => ['required', 'date']],
            ['name' => 'photo_label', 'label' => 'Photo label', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:80'], 'help' => 'Shown if the photo cannot load.'],
            ['name' => 'photo', 'label' => 'Photo', 'type' => 'image', 'rules' => ['nullable', 'string', 'max:500'], 'full' => true],
            ['name' => 'photo_alt', 'label' => 'Photo description (alt text)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150'], 'full' => true],
        ];
    }

    public static function columns(): array
    {
        return [
            ['key' => 'photo', 'label' => '', 'format' => 'image'],
            ['key' => 'published_on', 'label' => 'Date', 'format' => 'date'],
            ['key' => 'title', 'label' => 'Headline'],
        ];
    }

    public static function searchable(): array
    {
        return ['title', 'summary'];
    }

    public static function sorts(): array
    {
        return ['date' => 'published_on', 'title' => 'title'];
    }
}
