@extends('admin.layouts.app')
@section('title', $r::$label)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $r::$label }}</h1>
            <p>{{ $r::$description }}</p>
        </div>
        @if ($r::$creatable)
            <a class="btn btn-primary" href="{{ route('admin.resource.create', $r::$slug) }}">+ Add {{ Str::lower($r::$singular) }}</a>
        @endif
    </div>

    <div class="card">
        <form class="toolbar" method="GET" role="search">
            @if ($r::searchable())
                <div class="search">
                    <label class="sr-only" for="q">Search</label>
                    <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Search {{ Str::lower($r::$label) }}…">
                </div>
            @endif
            @foreach ($r::filters() as $name => $filter)
                <label class="sr-only" for="f-{{ $name }}">{{ $filter['label'] }}</label>
                <select id="f-{{ $name }}" name="{{ $name }}" data-autosubmit>
                    <option value="">{{ $filter['label'] }}</option>
                    @foreach ($filter['options'] as $value => $label)
                        <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            @endforeach
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="dir" value="{{ $direction }}">
            <button class="btn btn-outline" type="submit">Search</button>
            @if (request()->hasAny(array_merge(['q'], array_keys($r::filters()))))
                <a class="btn btn-ghost" href="{{ route('admin.resource.index', $r::$slug) }}">Clear</a>
            @endif
        </form>

        <div class="count-line">{{ $records->total() }} {{ Str::plural(Str::lower($r::$singular), $records->total()) }}</div>

        @if ($records->isEmpty())
            <div class="empty">Nothing found. @if (request()->hasAny(array_merge(['q'], array_keys($r::filters()))))Try a different search or clear the filters.@endif</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        @foreach ($r::columns() as $col)
                            @php $sortKey = array_search($col['key'], $r::sorts(), true) ?: (array_key_exists($col['key'], $r::sorts()) ? $col['key'] : null); @endphp
                            <th scope="col">
                                @if ($sortKey)
                                    @include('admin.partials.sort', ['key' => $sortKey, 'label' => $col['label']])
                                @else
                                    {{ $col['label'] }}
                                @endif
                            </th>
                        @endforeach
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($records as $record)
                        <tr>
                            @foreach ($r::columns() as $col)
                                <td>@include('admin.resource.cell', ['col' => $col, 'record' => $record])</td>
                            @endforeach
                            <td class="actions-cell">
                                <a class="btn btn-ghost btn-sm" href="{{ route('admin.resource.show', [$r::$slug, $record->getKey()]) }}">View</a>
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.resource.edit', [$r::$slug, $record->getKey()]) }}">Edit</a>
                                @if ($r::$deletable)
                                    <form method="POST" action="{{ route('admin.resource.destroy', [$r::$slug, $record->getKey()]) }}" data-confirm="Delete {{ Str::lower($r::$singular) }} “{{ $r::title($record) }}”? This cannot be undone.">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $records->links() }}
        @endif
    </div>
@endsection
