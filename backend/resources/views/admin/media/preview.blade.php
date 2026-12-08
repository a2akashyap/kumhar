{{-- Thumbnail for a media item: the image itself, or a tile showing the file extension. --}}
@if ($m->isImage())
    <img class="media-thumb{{ ! empty($small) ? ' small' : '' }}" src="{{ $m->url() }}" alt="{{ $m->alt_text }}" loading="lazy">
@else
    <span class="media-thumb file{{ ! empty($small) ? ' small' : '' }}" data-type="{{ $m->type }}" aria-hidden="true">{{ strtoupper($m->extension) }}</span>
@endif
