<?php

namespace App\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Describes one database-driven section of the website for the generic admin CRUD
 * (App\Http\Controllers\Admin\ResourceController and resources/views/admin/resource).
 *
 * Field definition keys: name, label, type (text|textarea|number|date|email|url|select|checkbox|lines|image),
 *   rules (validation), options (value => label, for select), help, placeholder, full (spans both columns).
 * Column definition keys: key, label, format (date|bool|toggle|badge|image|count), plus optional
 *   value (fn (Model) => string) for computed cells.
 */
abstract class Resource
{
    /** URL segment, e.g. "events". */
    public static string $slug;

    /** Eloquent model class. */
    public static string $model;

    /** Permission slug required for every action on this resource. */
    public static string $permission;

    public static string $label;

    public static string $singular;

    public static string $description = '';

    public static bool $creatable = true;

    public static bool $deletable = true;

    public static int $perPage = 20;

    abstract public static function fields(?Model $record = null): array;

    abstract public static function columns(): array;

    /** Columns searched by the "q" box. Relations use "relation.column". */
    public static function searchable(): array
    {
        return [];
    }

    /** Dropdown filters: name => ['label' => ..., 'options' => [value => label], 'apply' => fn (Builder, value)]. */
    public static function filters(): array
    {
        return [];
    }

    /** Columns the list can be sorted by (key => SQL column), first one is the default. */
    public static function sorts(): array
    {
        return ['id' => 'id'];
    }

    public static string $defaultDirection = 'desc';

    public static function query(): Builder
    {
        return static::$model::query();
    }

    /** Human-readable name of one record. */
    public static function title(Model $record): string
    {
        return (string) ($record->name ?? $record->title ?? '#' . $record->getKey());
    }

    /** Current value of a field for the edit form. */
    public static function formValue(?Model $record, array $field): mixed
    {
        $value = $record?->{$field['name']};

        return match (true) {
            $value instanceof Carbon => $value->format('Y-m-d'),
            $field['type'] === 'lines' => implode("\n", (array) ($value ?? [])),
            default => $value,
        };
    }

    /** Copy validated input onto the model. Override for derived attributes. */
    public static function fill(Model $record, array $data): void
    {
        foreach (static::fields($record) as $field) {
            if (($field['readonly'] ?? false) || ! array_key_exists($field['name'], $data)) {
                continue;
            }
            $value = $data[$field['name']];
            $record->{$field['name']} = match ($field['type']) {
                'lines' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $value)))),
                'checkbox' => (bool) $value,
                default => $value,
            };
        }
    }

    /** Extra tables on the record's detail page: [['title' => ..., 'columns' => [...], 'rows' => [[...]]]]. */
    public static function related(Model $record): array
    {
        return [];
    }

    /** Boolean columns that can be switched straight from the list. */
    public static function toggles(): array
    {
        return array_column(array_filter(static::columns(), fn ($c) => ($c['format'] ?? null) === 'toggle'), 'key');
    }
}
