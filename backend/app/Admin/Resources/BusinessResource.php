<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Business;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BusinessResource extends Resource
{
    public static string $slug = 'businesses';
    public static string $model = Business::class;
    public static string $permission = 'businesses.manage';
    public static string $label = 'Business directory';
    public static string $singular = 'Business';
    public static string $description = 'Shops, clinics and services listed on the Business page.';

    public static function fields(?Model $record = null): array
    {
        return [
            ['name' => 'name', 'label' => 'Business name', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            ['name' => 'owner', 'label' => 'Owner', 'type' => 'text', 'rules' => ['required', 'string', 'max:120']],
            ['name' => 'category', 'label' => 'Category', 'type' => 'text', 'placeholder' => 'e.g. Healthcare', 'rules' => ['required', 'string', 'max:60'], 'help' => 'Each category becomes a filter chip.'],
            ['name' => 'phone', 'label' => 'Phone', 'type' => 'text', 'rules' => ['required', 'string', 'max:30']],
            ['name' => 'hours', 'label' => 'Opening hours', 'type' => 'text', 'rules' => ['required', 'string', 'max:80']],
            ['name' => 'address', 'label' => 'Address', 'type' => 'text', 'rules' => ['required', 'string', 'max:200']],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:1000'], 'full' => true],
            ['name' => 'is_verified', 'label' => 'Show the "Samaj member" badge', 'type' => 'checkbox', 'rules' => ['boolean']],
        ];
    }

    public static function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Business'],
            ['key' => 'owner', 'label' => 'Owner'],
            ['key' => 'category', 'label' => 'Category', 'format' => 'badge'],
            ['key' => 'phone', 'label' => 'Phone'],
            ['key' => 'is_verified', 'label' => 'Member badge', 'format' => 'toggle'],
        ];
    }

    public static function searchable(): array
    {
        return ['name', 'owner', 'address', 'category'];
    }

    public static function filters(): array
    {
        $categories = Business::distinct()->orderBy('category')->pluck('category')->all();

        return [
            'category' => ['label' => 'All categories', 'options' => array_combine($categories, $categories) ?: [],
                'apply' => fn (Builder $q, $v) => $q->where('category', $v)],
        ];
    }

    public static function sorts(): array
    {
        return ['newest' => 'id', 'name' => 'name', 'category' => 'category'];
    }
}
