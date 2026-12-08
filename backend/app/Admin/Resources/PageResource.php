<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Page;
use Illuminate\Database\Eloquent\Model;

/** The website's pages are fixed by the frontend routes, so they can be edited but not added or removed. */
class PageResource extends Resource
{
    public static string $slug = 'pages';
    public static string $model = Page::class;
    public static string $permission = 'pages.manage';
    public static string $label = 'Pages';
    public static string $singular = 'Page';
    public static string $description = 'Browser title, search-engine description and banner text of each website page.';
    public static bool $creatable = false;
    public static bool $deletable = false;
    public static string $defaultDirection = 'asc';

    public static function fields(?Model $record = null): array
    {
        $banner = $record?->slug !== 'home';

        return array_values(array_filter([
            ['name' => 'meta_title', 'label' => 'Browser title', 'type' => 'text', 'rules' => ['required', 'string', 'max:120'], 'full' => true, 'help' => 'Shown in the browser tab and search results.'],
            ['name' => 'meta_description', 'label' => 'Search description', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:300'], 'full' => true, 'help' => 'About 150 characters works best for search engines.'],
            $banner ? ['name' => 'heading', 'label' => 'Page heading', 'type' => 'text', 'rules' => ['required', 'string', 'max:120']] : null,
            $banner ? ['name' => 'heading_hi', 'label' => 'Hindi heading', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:120']] : null,
            $banner ? ['name' => 'intro', 'label' => 'Banner text', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:500'], 'full' => true] : null,
        ]));
    }

    public static function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Page'],
            ['key' => 'path', 'label' => 'Address', 'value' => fn ($p) => $p->slug === 'home' ? '/' : '/' . $p->slug],
            ['key' => 'meta_title', 'label' => 'Browser title'],
            ['key' => 'updated_at', 'label' => 'Last changed', 'format' => 'date'],
        ];
    }

    public static function searchable(): array
    {
        return ['name', 'meta_title', 'heading'];
    }
}
