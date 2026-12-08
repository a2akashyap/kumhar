{{-- One form field. Expects $field (see App\Admin\Resource) and $value. --}}
@php
    $name = $field['name'];
    $id = 'f-' . $name;
    $required = in_array('required', $field['rules'] ?? [], true);
    $invalid = $errors->has($name);
    $describedBy = trim(($invalid ? $id . '-error ' : '') . (! empty($field['help']) ? $id . '-help' : ''));
@endphp
<div @class(['field', 'full' => ($field['full'] ?? false) || in_array($field['type'], ['checkbox', 'image'], true)])>
    @if ($field['type'] === 'checkbox')
        <input type="hidden" name="{{ $name }}" value="0">
        <label class="check">
            <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="1" @checked($value) @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
            <span>{{ $field['label'] }} @if (! empty($field['help']))<small id="{{ $id }}-help">{{ $field['help'] }}</small>@endif</span>
        </label>
    @else
        <label for="{{ $id }}">{{ $field['label'] }}@if ($required)<span class="req" aria-hidden="true">*</span>@endif</label>

        @switch($field['type'])
            @case('textarea')
            @case('lines')
                <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $field['type'] === 'lines' ? 5 : 4 }}" @class(['is-invalid' => $invalid]) @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @required($required)>{{ $value }}</textarea>
                @break
            @case('select')
                <select id="{{ $id }}" name="{{ $name }}" @class(['is-invalid' => $invalid]) @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @required($required)>
                    @foreach ($field['options'] as $optValue => $optLabel)
                        <option value="{{ $optValue }}" @selected((string) $value === (string) $optValue)>{{ $optLabel }}</option>
                    @endforeach
                </select>
                @break
            @case('image')
                <div class="image-field" data-image-field>
                    <img class="preview" @class(['is-invalid' => $invalid]) @if ($preview = \App\Admin\Photo::url($value)) src="{{ $preview }}" @endif alt="">
                    <div class="inputs">
                        {{-- The chosen photo is kept in this hidden field (a media library URL, or an Unsplash id for the original content). --}}
                        <input type="hidden" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}">
                        @can('media.manage')
                            <div class="actions">
                                <button class="btn btn-outline" type="button" data-media-picker="{{ route('admin.media.index') }}"
                                        data-upload-url="{{ route('admin.media.store') }}" data-token="{{ csrf_token() }}">Choose from media library</button>
                                <button class="btn btn-ghost" type="button" data-image-remove @disabled(blank($value))>Remove photo</button>
                            </div>
                            <span class="help" data-image-status>{{ $value ? 'Photo selected.' : 'No photo selected.' }}</span>
                        @else
                            <span class="help">You do not have permission to change photos. Ask a Super Admin for the “Manage media library” permission.</span>
                        @endcan
                    </div>
                </div>
                @break
            @default
                <input type="{{ $field['type'] }}" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}"
                       @if (! empty($field['placeholder'])) placeholder="{{ $field['placeholder'] }}" @endif
                       @class(['is-invalid' => $invalid]) @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @required($required)>
        @endswitch

        @if (! empty($field['help']))<span class="help" id="{{ $id }}-help">{{ $field['help'] }}</span>@endif
    @endif
    @if ($invalid)
        <span class="error" id="{{ $id }}-error">{{ $errors->first($name) }}</span>
    @endif
</div>
