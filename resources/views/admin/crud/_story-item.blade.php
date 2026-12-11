@php
    $row = $row ?? [];
    $itemId = (int) ($row['id'] ?? (is_object($item) ? $item->id : 0));
    $image = (string) ($row['image'] ?? (is_object($item) ? ($item->image ?? '') : ''));
    $poster = (string) ($row['poster'] ?? (is_object($item) ? ($item->poster ?? '') : ''));
    $desktop = (string) ($row['video_desktop'] ?? (is_object($item) ? ($item->video_desktop ?? '') : ''));
    $mobile = (string) ($row['video_mobile'] ?? (is_object($item) ? ($item->video_mobile ?? '') : ''));
    $caption = (string) ($row['caption'] ?? (is_object($item) ? ($item->caption ?? '') : ''));
    $isActive = array_key_exists('is_active', $row)
        ? filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN)
        : (is_object($item) ? (bool) ($item->is_active ?? true) : true);
    $removed = ! empty($row['remove']);
    $media = $image ?: $desktop ?: $mobile ?: $poster;
    $type = $image ? 'image' : (($desktop || $mobile) ? 'video' : ($poster ? 'image' : ''));
@endphp
<div class="crud-story-item" data-story-item
     data-media-type="{{ $type }}"
     data-media-src="{{ $media ? img($media) : '' }}"
     @if($removed) hidden @endif>
    <button type="button" class="crud-story-tile {{ $media ? '' : 'is-empty' }}" data-story-edit
            title="{{ $caption !== '' ? $caption : 'Story tanpa caption' }}"
            aria-label="Ubah story {{ $caption !== '' ? $caption : 'tanpa caption' }}">
        <span class="crud-story-thumb" data-story-thumb>
            @if($type === 'video')
                <video src="{{ img($media) }}#t=0.1" muted playsinline preload="metadata"></video>
            @elseif($media)
                <img src="{{ img($media) }}" alt="">
            @else
                <span class="crud-story-plus">+</span>
            @endif
            <span class="crud-story-type" data-story-type-label>{{ $type === 'video' ? 'Video' : ($media ? 'Gambar' : '') }}</span>
            <span class="crud-story-inactive-dot" data-story-inactive @if($isActive) hidden @endif title="Tidak tampil"></span>
        </span>
    </button>

    <div class="crud-story-data" hidden>
        <input type="hidden" name="story_items[{{ $index }}][id]" value="{{ $itemId ?: '' }}" data-story-id>
        <input type="hidden" name="story_items[{{ $index }}][remove]" value="{{ $removed ? '1' : '0' }}" data-story-remove-flag>
        <input type="hidden" name="story_items[{{ $index }}][image]" value="{{ $image }}" data-story-path="image">
        <input type="hidden" name="story_items[{{ $index }}][poster]" value="{{ $poster }}" data-story-path="poster">
        <input type="hidden" name="story_items[{{ $index }}][video_desktop]" value="{{ $desktop }}" data-story-path="video_desktop">
        <input type="hidden" name="story_items[{{ $index }}][video_mobile]" value="{{ $mobile }}" data-story-path="video_mobile">
        <input type="hidden" name="story_items[{{ $index }}][caption]" value="{{ $caption }}" data-story-caption>
        <input type="hidden" name="story_items[{{ $index }}][is_active]" value="{{ $isActive ? '1' : '0' }}" data-story-active>
        <input type="file" name="story_items[{{ $index }}][media_file]" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" data-story-file>
    </div>
</div>
