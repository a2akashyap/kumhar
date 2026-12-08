{{-- Sortable column header. Expects $key, $label, $sort, $direction. --}}
@php $isCurrent = $sort === $key; @endphp
<a href="{{ request()->fullUrlWithQuery(['sort' => $key, 'dir' => $isCurrent && $direction === 'asc' ? 'desc' : 'asc', 'page' => null]) }}"
   @if ($isCurrent) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
    {{ $label }}@if ($isCurrent) <span class="dir">{{ $direction === 'asc' ? '▲' : '▼' }}</span>@endif
</a>
