<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EventResource extends Resource
{
    public static string $slug = 'events';
    public static string $model = Event::class;
    public static string $permission = 'events.manage';
    public static string $label = 'Events';
    public static string $singular = 'Event';
    public static string $description = 'Festivals, sammelans and seva camps shown on the Home and Events pages.';

    public const CATEGORIES = ['Festival', 'Felicitation', 'Seva', 'Sammelan'];

    public static function fields(?Model $record = null): array
    {
        return [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => ['required', 'string', 'max:200'], 'full' => true],
            ['name' => 'category', 'label' => 'Category', 'type' => 'select', 'options' => array_combine(self::CATEGORIES, self::CATEGORIES), 'rules' => ['required', 'in:' . implode(',', self::CATEGORIES)]],
            ['name' => 'event_date', 'label' => 'Date', 'type' => 'date', 'rules' => ['required', 'date']],
            ['name' => 'event_time', 'label' => 'Time', 'type' => 'text', 'placeholder' => 'e.g. 6:30 PM onwards', 'rules' => ['required', 'string', 'max:60']],
            ['name' => 'venue', 'label' => 'Venue', 'type' => 'text', 'rules' => ['required', 'string', 'max:200']],
            ['name' => 'photo', 'label' => 'Photo', 'type' => 'image', 'rules' => ['nullable', 'string', 'max:500'], 'full' => true],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:2000'], 'full' => true],
        ];
    }

    public static function columns(): array
    {
        return [
            ['key' => 'photo', 'label' => '', 'format' => 'image'],
            ['key' => 'event_date', 'label' => 'Date', 'format' => 'date'],
            ['key' => 'title', 'label' => 'Title'],
            ['key' => 'category', 'label' => 'Category', 'format' => 'badge'],
            ['key' => 'venue', 'label' => 'Venue'],
            ['key' => 'registrations_count', 'label' => 'Registrations', 'format' => 'count'],
        ];
    }

    public static function query(): Builder
    {
        return Event::query()->withCount('registrations');
    }

    public static function searchable(): array
    {
        return ['title', 'venue', 'description'];
    }

    public static function filters(): array
    {
        return [
            'when' => ['label' => 'All dates', 'options' => ['upcoming' => 'Upcoming', 'past' => 'Past'],
                'apply' => fn (Builder $q, $v) => $q->where('event_date', $v === 'past' ? '<' : '>=', today())],
            'category' => ['label' => 'All categories', 'options' => array_combine(self::CATEGORIES, self::CATEGORIES),
                'apply' => fn (Builder $q, $v) => $q->where('category', $v)],
        ];
    }

    public static function sorts(): array
    {
        return ['date' => 'event_date', 'title' => 'title', 'registrations' => 'registrations_count'];
    }

    public static function related(Model $record): array
    {
        $rows = $record->registrations()->with('user')->latest()->get()->map(fn ($r) => [
            $r->user?->name ?? '(deleted user)', $r->user?->mobile, $r->created_at->format('d M Y, g:i A'),
        ]);

        return [['title' => 'Registrations (' . $rows->count() . ')', 'columns' => ['Name', 'Mobile', 'Registered on'], 'rows' => $rows->all(), 'empty' => 'No one has registered yet.']];
    }
}
