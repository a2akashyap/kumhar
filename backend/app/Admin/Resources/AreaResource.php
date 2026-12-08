<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Area;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class AreaResource extends Resource
{
    public static string $slug = 'areas';
    public static string $model = Area::class;
    public static string $permission = 'content.manage';
    public static string $label = 'Areas';
    public static string $singular = 'Area';
    public static string $description = 'Indore areas offered in the registration form and the directory filter.';
    public static string $defaultDirection = 'asc';

    public static function fields(?Model $record = null): array
    {
        return [
            ['name' => 'name', 'label' => 'Area name', 'type' => 'text', 'rules' => ['required', 'string', 'max:100', Rule::unique('areas', 'name')->ignore($record?->id)]],
        ];
    }

    public static function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Area'],
            ['key' => 'members_count', 'label' => 'Families', 'format' => 'count'],
        ];
    }

    public static function query(): Builder
    {
        return Area::query()->withCount('members');
    }

    public static function searchable(): array
    {
        return ['name'];
    }

    public static function sorts(): array
    {
        return ['name' => 'name', 'families' => 'members_count'];
    }
}
