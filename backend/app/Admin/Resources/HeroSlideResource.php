<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\HeroSlide;
use Illuminate\Database\Eloquent\Model;

class HeroSlideResource extends Resource
{
    public static string $slug = 'hero-slides';
    public static string $model = HeroSlide::class;
    public static string $permission = 'content.manage';
    public static string $label = 'Home slider';
    public static string $singular = 'Slide';
    public static string $description = 'Slides in the hero slider at the top of the Home page, in display order. Hidden slides are not shown.';
    public static string $defaultDirection = 'asc';

    /** A button link is a path on the website ("/events") or a full web address. */
    private const URL_RULE = 'regex:#^(/[^\s]*|https?://[^\s]+)$#';

    public static function fields(?Model $record = null): array
    {
        return [
            ['name' => 'title', 'label' => 'Heading', 'type' => 'text', 'rules' => ['required', 'string', 'max:200'], 'full' => true],
            ['name' => 'greeting', 'label' => 'Small greeting above the heading', 'type' => 'text', 'placeholder' => '॥ स्वागतम् ॥', 'rules' => ['nullable', 'string', 'max:60']],
            ['name' => 'sort_order', 'label' => 'Display order', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0', 'max:9999'], 'help' => 'Lower numbers appear first.'],
            ['name' => 'text', 'label' => 'Text', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:300'], 'full' => true],
            ['name' => 'primary_label', 'label' => 'Main button text', 'type' => 'text', 'placeholder' => 'Upcoming events', 'rules' => ['nullable', 'required_with:primary_url', 'string', 'max:40']],
            ['name' => 'primary_url', 'label' => 'Main button link', 'type' => 'text', 'placeholder' => '/events', 'rules' => ['nullable', 'required_with:primary_label', 'string', 'max:255', self::URL_RULE], 'help' => 'A page of this website (like /events) or a full web address. Leave both empty for no button.'],
            ['name' => 'secondary_label', 'label' => 'Second button text', 'type' => 'text', 'rules' => ['nullable', 'required_with:secondary_url', 'string', 'max:40']],
            ['name' => 'secondary_url', 'label' => 'Second button link', 'type' => 'text', 'placeholder' => '/membership', 'rules' => ['nullable', 'required_with:secondary_label', 'string', 'max:255', self::URL_RULE]],
            ['name' => 'photo', 'label' => 'Background photo', 'type' => 'image', 'rules' => ['required', 'string', 'max:500'], 'full' => true, 'help' => 'A wide landscape photo, at least 1600 px across, works best.'],
            ['name' => 'photo_alt', 'label' => 'Photo description (alt text)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150'], 'full' => true],
            ['name' => 'is_active', 'label' => 'Show this slide on the website', 'type' => 'checkbox', 'rules' => ['boolean']],
        ];
    }

    public static function columns(): array
    {
        return [
            ['key' => 'photo', 'label' => '', 'format' => 'image'],
            ['key' => 'title', 'label' => 'Heading'],
            ['key' => 'sort_order', 'label' => 'Order'],
            ['key' => 'is_active', 'label' => 'Shown', 'format' => 'toggle'],
        ];
    }

    public static function searchable(): array
    {
        return ['title', 'text', 'greeting'];
    }

    public static function sorts(): array
    {
        return ['order' => 'sort_order', 'heading' => 'title'];
    }
}
