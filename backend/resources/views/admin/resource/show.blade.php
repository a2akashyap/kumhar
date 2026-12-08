@extends('admin.layouts.app')
@section('title', $r::title($record))

@section('content')
    <div class="page-head">
        <div>
            <div class="crumb"><a href="{{ route('admin.resource.index', $r::$slug) }}">{{ $r::$label }}</a> ›</div>
            <h1>{{ $r::title($record) }}</h1>
        </div>
        <div class="actions">
            <a class="btn btn-primary" href="{{ route('admin.resource.edit', [$r::$slug, $record->getKey()]) }}">Edit</a>
            @if ($r::$deletable)
                <form method="POST" action="{{ route('admin.resource.destroy', [$r::$slug, $record->getKey()]) }}" data-confirm="Delete {{ Str::lower($r::$singular) }} “{{ $r::title($record) }}”? This cannot be undone.">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger" type="submit">Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <dl class="details">
            @foreach ($r::fields($record) as $field)
                @php $value = $r::formValue($record, $field); @endphp
                <dt>{{ $field['label'] }}</dt>
                <dd>
                    @switch($field['type'])
                        @case('checkbox') {!! $value ? '<span class="badge badge-green">Yes</span>' : '<span class="badge badge-grey">No</span>' !!} @break
                        @case('select') {{ $field['options'][$value] ?? $value ?? '—' }} @break
                        @case('date') {{ $value ? \Illuminate\Support\Carbon::parse($value)->format('l, j F Y') : '—' }} @break
                        @case('image')
                            @if ($url = \App\Admin\Photo::url($value, 640))<img src="{{ $url }}" alt="">@else — @endif
                            @break
                        @default {{ filled($value) ? $value : '—' }}
                    @endswitch
                </dd>
            @endforeach
            <dt>Last changed</dt>
            <dd>{{ $record->updated_at?->format('d M Y, g:i A') ?? '—' }}</dd>
        </dl>
    </div>

    @foreach ($related as $block)
        <div class="card">
            <div class="card-head">
                <h2>{{ $block['title'] }}</h2>
                @isset($block['link'])<a class="btn btn-outline btn-sm" href="{{ $block['link']['route'] }}">{{ $block['link']['label'] }}</a>@endisset
            </div>
            @if (empty($block['rows']))
                <div class="empty">{{ $block['empty'] ?? 'Nothing here yet.' }}</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr>@foreach ($block['columns'] as $c)<th scope="col">{{ $c }}</th>@endforeach</tr></thead>
                        <tbody>
                        @foreach ($block['rows'] as $row)
                            <tr>@foreach ($row as $cell)<td>{{ $cell ?? '—' }}</td>@endforeach</tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endforeach
@endsection
