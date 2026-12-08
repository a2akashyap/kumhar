<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Every configurable setting: key => [label, group, type, default, validation rules].
     * Defaults match the original website.
     */
    public const SCHEMA = [
        'site_name' => ['Site name', 'General', 'text', 'Bardiya Samaj Indore', ['required', 'string', 'max:100']],
        'footer_about' => ['Footer description', 'General', 'textarea', 'A community of families in Indore, coming together for festivals, seva and each other.', ['nullable', 'string', 'max:300']],
        'footer_note' => ['Footer note', 'General', 'text', 'Demonstration website — contact details are placeholders.', ['nullable', 'string', 'max:200']],
        'address_short' => ['Short address (top bar)', 'Contact details', 'text', 'Prajapati Dharamshala, Near Marimata Square, Indore', ['required', 'string', 'max:120']],
        'address' => ['Full address', 'Contact details', 'text', 'Prajapati Dharamshala, Near Marimata Square, Indore, Madhya Pradesh, India', ['required', 'string', 'max:200']],
        'phone' => ['Phone', 'Contact details', 'text', '+91 00000 00000', ['required', 'string', 'max:30']],
        'email' => ['Email', 'Contact details', 'email', 'info@bardiyasamaj.example', ['required', 'email', 'max:150']],
        'office_hours' => ['Office hours', 'Contact details', 'text', 'Office: 10 AM – 6 PM, Monday to Saturday', ['nullable', 'string', 'max:100']],
        'map_query' => ['Map location', 'Contact details', 'text', 'Marimata Square, Indore, Madhya Pradesh', ['required', 'string', 'max:150']],
        'facebook_url' => ['Facebook URL', 'Social links', 'url', '', ['nullable', 'url', 'max:255']],
        'instagram_url' => ['Instagram URL', 'Social links', 'url', '', ['nullable', 'url', 'max:255']],
        'youtube_url' => ['YouTube URL', 'Social links', 'url', '', ['nullable', 'url', 'max:255']],
        'whatsapp_url' => ['WhatsApp group URL', 'Social links', 'url', '', ['nullable', 'url', 'max:255']],
        'registrations_open' => ['Accept new member registrations', 'Features', 'boolean', '1', ['boolean']],
        'contact_form_open' => ['Accept contact form messages', 'Features', 'boolean', '1', ['boolean']],
    ];

    private const CACHE_KEY = 'site-settings';

    /** All settings as key => value, with defaults filled in. */
    public static function values(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());
        $values = [];
        foreach (self::SCHEMA as $key => [, , $type, $default]) {
            $value = $stored[$key] ?? $default;
            $values[$key] = $type === 'boolean' ? (bool) $value : $value;
        }

        return $values;
    }

    public static function read(string $key): mixed
    {
        return static::values()[$key] ?? null;
    }

    /** Save the given values and return the keys whose value changed. */
    public static function store(array $values): array
    {
        $current = static::values();
        $changed = [];
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::SCHEMA)) {
                continue;
            }
            $value = self::SCHEMA[$key][2] === 'boolean' ? ($value ? '1' : '0') : (string) ($value ?? '');
            $old = is_bool($current[$key]) ? ($current[$key] ? '1' : '0') : (string) $current[$key];
            if ($old !== $value) {
                static::updateOrCreate(['key' => $key], ['value' => $value]);
                $changed[] = $key;
            }
        }
        Cache::forget(self::CACHE_KEY);

        return $changed;
    }
}
