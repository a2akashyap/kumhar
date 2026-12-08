{{-- One table cell for a resource column. Expects $r, $col, $record. --}}
@php
    $value = isset($col['value']) ? $col['value']($record) : $record->{$col['key']};
    $format = $col['format'] ?? null;
@endphp
@switch($format)
    @case('date')
        {{ $value ? \Illuminate\Support\Carbon::parse($value)->format('d M Y') : '—' }}
        @break
    @case('badge')
        @if (filled($value))<span class="badge">{{ $value }}</span>@else — @endif
        @break
    @case('count')
        {{ number_format((int) $value) }}
        @break
    @case('image')
        @if ($url = \App\Admin\Photo::url($value, 160))
            <img class="thumb" src="{{ $url }}" alt="" loading="lazy">
        @else
            <span class="thumb" aria-hidden="true"></span>
        @endif
        @break
    @case('toggle')
        <form method="POST" action="{{ route('admin.resource.toggle', [$r::$slug, $record->getKey(), $col['key']]) }}">
            @csrf
            <button type="submit" @class(['toggle', 'on' => $value]) aria-pressed="{{ $value ? 'true' : 'false' }}" title="Click to switch {{ $value ? 'off' : 'on' }}">
                <span class="track"></span><span class="sr-only">{{ $col['label'] }}: </span>{{ $value ? 'Yes' : 'No' }}
            </button>
        </form>
        @break
    @default
        {{ filled($value) ? Str::limit((string) $value, 80) : '—' }}
@endswitch
