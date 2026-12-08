<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\CommitteeMember;
use Illuminate\Database\Eloquent\Model;

class CommitteeMemberResource extends Resource
{
    public static string $slug = 'committee';
    public static string $model = CommitteeMember::class;
    public static string $permission = 'content.manage';
    public static string $label = 'Committee';
    public static string $singular = 'Committee member';
    public static string $description = 'The Karyakarini shown on the About page, in display order.';
    public static string $defaultDirection = 'asc';

    public static function fields(?Model $record = null): array
    {
        $mobile = function (string $attribute, mixed $value, \Closure $fail) {
            if (filled($value) && ! preg_match('/^[6-9]\d{9}$/', substr(preg_replace('/\D/', '', (string) $value), -10))) {
                $fail('Enter a valid 10-digit mobile number.');
            }
        };

        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'placeholder' => 'e.g. Shri Prakash Bardiya', 'rules' => ['required', 'string', 'max:120']],
            ['name' => 'role', 'label' => 'Position', 'type' => 'text', 'placeholder' => 'e.g. President', 'rules' => ['required', 'string', 'max:80']],
            ['name' => 'mobile', 'label' => 'Mobile number', 'type' => 'text', 'placeholder' => '98765 43210', 'rules' => ['nullable', 'string', 'max:20', $mobile]],
            ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'rules' => ['nullable', 'email', 'max:150']],
            ['name' => 'profession', 'label' => 'Profession / occupation', 'type' => 'text', 'placeholder' => 'e.g. Chartered Accountant', 'rules' => ['nullable', 'string', 'max:120']],
            ['name' => 'sort_order', 'label' => 'Display order', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0', 'max:9999'], 'help' => 'Lower numbers appear first.'],
            ['name' => 'address', 'label' => 'Address', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255'], 'full' => true],
            ['name' => 'bio', 'label' => 'About (short note)', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:300'], 'full' => true, 'help' => 'A line or two about their service to the samaj. Up to 300 characters.'],
            ['name' => 'photo', 'label' => 'Profile photo', 'type' => 'image', 'rules' => ['nullable', 'string', 'max:500'], 'help' => 'A square or portrait photo works best. Without one, the initials are shown.'],
            ['name' => 'show_contact', 'label' => 'Show mobile and email on the website', 'type' => 'checkbox', 'rules' => ['boolean'], 'help' => 'Off by default. When off, the contact details are kept private and only visible here in the admin panel.'],
            ['name' => 'is_active', 'label' => 'Show this member on the About page', 'type' => 'checkbox', 'rules' => ['boolean']],
        ];
    }

    /** Store mobile numbers as their last 10 digits, like everywhere else. */
    public static function fill(Model $record, array $data): void
    {
        if (filled($data['mobile'] ?? null)) {
            $data['mobile'] = substr(preg_replace('/\D/', '', $data['mobile']), -10);
        }
        parent::fill($record, $data);
    }

    public static function columns(): array
    {
        return [
            ['key' => 'photo', 'label' => '', 'format' => 'image'],
            ['key' => 'sort_order', 'label' => 'Order'],
            ['key' => 'name', 'label' => 'Name'],
            ['key' => 'role', 'label' => 'Position', 'format' => 'badge'],
            ['key' => 'mobile', 'label' => 'Mobile'],
            ['key' => 'is_active', 'label' => 'Shown', 'format' => 'toggle'],
        ];
    }

    public static function searchable(): array
    {
        return ['name', 'role', 'mobile', 'email', 'profession'];
    }

    public static function sorts(): array
    {
        return ['order' => 'sort_order', 'name' => 'name'];
    }
}
