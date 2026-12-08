<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Area;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MemberResource extends Resource
{
    public static string $slug = 'members';
    public static string $model = Member::class;
    public static string $permission = 'members.manage';
    public static string $label = 'Member directory';
    public static string $singular = 'Family';
    public static string $description = 'Families in the public member directory. Website registrations arrive here as pending.';

    public const GROUPS = ['Business', 'Education', 'Engineering', 'Finance', 'Legal', 'Medical', 'Other'];

    public static function fields(?Model $record = null): array
    {
        return [
            ['name' => 'name', 'label' => 'Head of family', 'type' => 'text', 'rules' => ['required', 'string', 'max:120']],
            ['name' => 'profession', 'label' => 'Profession', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:120']],
            ['name' => 'profession_group', 'label' => 'Profession group', 'type' => 'select', 'options' => array_combine(self::GROUPS, self::GROUPS), 'rules' => ['required', 'in:' . implode(',', self::GROUPS)], 'help' => 'Used for the filter chips in the directory.'],
            ['name' => 'area_id', 'label' => 'Area', 'type' => 'select', 'options' => ['' => '— Not set —'] + Area::orderBy('name')->pluck('name', 'id')->all(), 'rules' => ['nullable', 'exists:areas,id']],
            ['name' => 'plan', 'label' => 'Membership type', 'type' => 'select', 'options' => ['Family' => 'Family', 'Individual' => 'Individual'], 'rules' => ['required', 'in:Family,Individual']],
            ['name' => 'family_size', 'label' => 'Family members (count)', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:99']],
            ['name' => 'member_since', 'label' => 'Member since (year)', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1900', 'max:' . (date('Y') + 1)]],
            ['name' => 'family', 'label' => 'Family members', 'type' => 'lines', 'rules' => ['nullable', 'string', 'max:2000'], 'help' => 'One per line — name, relation, profession.', 'full' => true],
            ['name' => 'is_verified', 'label' => 'Verified by the committee', 'type' => 'checkbox', 'rules' => ['boolean']],
            ['name' => 'is_visible', 'label' => 'Shown in the public directory', 'type' => 'checkbox', 'rules' => ['boolean'], 'help' => 'Families can also change this from their profile.'],
        ];
    }

    public static function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Head of family'],
            ['key' => 'area', 'label' => 'Area', 'value' => fn ($m) => $m->area?->name ?? '—'],
            ['key' => 'profession_group', 'label' => 'Group', 'format' => 'badge'],
            ['key' => 'account', 'label' => 'Website account', 'value' => fn ($m) => $m->user?->mobile ?? '—'],
            ['key' => 'is_verified', 'label' => 'Verified', 'format' => 'toggle'],
            ['key' => 'is_visible', 'label' => 'Visible', 'format' => 'toggle'],
        ];
    }

    public static function query(): Builder
    {
        return Member::query()->with(['area', 'user']);
    }

    public static function searchable(): array
    {
        return ['name', 'profession', 'user.mobile'];
    }

    public static function filters(): array
    {
        return [
            'status' => ['label' => 'Any status', 'options' => ['pending' => 'Pending verification', 'verified' => 'Verified'],
                'apply' => fn (Builder $q, $v) => $q->where('is_verified', $v === 'verified')],
            'area' => ['label' => 'All areas', 'options' => Area::orderBy('name')->pluck('name', 'id')->all(),
                'apply' => fn (Builder $q, $v) => $q->where('area_id', $v)],
            'group' => ['label' => 'All groups', 'options' => array_combine(self::GROUPS, self::GROUPS),
                'apply' => fn (Builder $q, $v) => $q->where('profession_group', $v)],
        ];
    }

    public static function sorts(): array
    {
        return ['newest' => 'id', 'name' => 'name', 'since' => 'member_since'];
    }

    public static function related(Model $record): array
    {
        if (! $record->user) {
            return [['title' => 'Website account', 'columns' => [], 'rows' => [], 'empty' => 'This family was added by the committee and has no website login.']];
        }

        return [['title' => 'Website account', 'columns' => ['Name', 'Mobile', 'Email', 'Registered'],
            'rows' => [[$record->user->name, $record->user->mobile, $record->user->email ?? '—', $record->user->created_at->format('d M Y')]],
            'link' => ['label' => 'Open user account', 'route' => route('admin.users.show', $record->user)]]];
    }
}
