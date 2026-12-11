@php
    $row = $row ?? [];
    $path = fn (string $key) => (string) ($row[$key] ?? (is_object($item) ? ($item->{$key} ?? '') : ''));
    $poster = $path('poster');
    $desktop = $path('video_desktop');
    $mobile = $path('video_mobile');
    $caption = (string) ($row['caption'] ?? (is_object($item) ? ($item->caption ?? '') : ''));
    $itemId = (int) ($row['id'] ?? (is_object($item) ? $item->id : 0));
    $removed = ! empty($row['remove']);
    $fileName = fn (string $value) => $value !== '' ? basename($value) : '';
@endphp
<div class="crud-story-item {{ $removed ? 'is-removed' : '' }}" data-story-item @if($removed) hidden @endif>
    <div class="crud-story-item-head">
        <div class="crud-story-heading">
            <span class="crud-story-number" data-story-number></span>
            <small>satu video cerita</small>
        </div>
        <button type="button" class="crud-mini-btn is-danger" data-story-remove>
            <i data-lucide="trash-2" class="i"></i> Hapus
        </button>
    </div>
    <input type="hidden" name="story_items[{{ $index }}][id]" value="{{ $itemId ?: '' }}">
    <input type="hidden" name="story_items[{{ $index }}][remove]" value="{{ $removed ? '1' : '0' }}" data-story-remove-flag>

    <div class="crud-story-grid">
        <div class="crud-story-block">
            <label class="crud-story-label">Poster segmen <small>(opsional)</small></label>
            @if($poster !== '')
                <div class="crud-story-poster">
                    <img src="{{ img($poster) }}" alt="Poster segmen">
                    <span>{{ $fileName($poster) }}</span>
                </div>
            @endif
            <input type="hidden" name="story_items[{{ $index }}][poster]" value="{{ $poster }}">
            <input class="form-control crud-input" type="file" name="story_items[{{ $index }}][poster_file]" accept="image/*" data-story-file="poster">
            <small class="crud-story-note">JPG, PNG, atau WEBP · maks 4 MB</small>
        </div>
        <div class="crud-story-block">
            <label class="crud-story-label">Video utama (16:9)</label>
            @if($desktop !== '')
                <span class="crud-story-file">{{ $fileName($desktop) }}</span>
            @endif
            <input type="hidden" name="story_items[{{ $index }}][video_desktop]" value="{{ $desktop }}">
            <input class="form-control crud-input" type="file" name="story_items[{{ $index }}][desktop_file]" accept="video/mp4,video/webm" data-story-file="desktop">
            <small class="crud-story-note">MP4 atau WebM · maks 50 MB</small>
        </div>
        <div class="crud-story-block">
            <label class="crud-story-label">Versi HP dari video ini (9:16) <small>(opsional)</small></label>
            @if($mobile !== '')
                <span class="crud-story-file">{{ $fileName($mobile) }}</span>
            @endif
            <input type="hidden" name="story_items[{{ $index }}][video_mobile]" value="{{ $mobile }}">
            <input class="form-control crud-input" type="file" name="story_items[{{ $index }}][mobile_file]" accept="video/mp4,video/webm" data-story-file="mobile">
            <small class="crud-story-note">Hanya versi vertikal video yang sama. Untuk video lain, tambah kartu baru.</small>
            <div class="crud-story-mobile-warn" data-story-mobile-warn hidden>
                <span>Video ini terdeteksi bukan vertikal (9:16). Kalau ini video lain, jangan simpan di sini.</span>
                <button type="button" class="crud-mini-btn" data-story-promote>
                    <i data-lucide="plus" class="i"></i> Jadikan video terpisah
                </button>
            </div>
        </div>
    </div>

    <label class="crud-story-label" for="story-caption-{{ $index }}">Teks segmen <small>(opsional)</small></label>
    <input class="form-control crud-input" id="story-caption-{{ $index }}" type="text"
           name="story_items[{{ $index }}][caption]" value="{{ $caption }}" maxlength="200"
           placeholder="Contoh: Proses pemotongan bahan">
</div>
