@php
    $name = $f['name'];
    $type = $f['type'] ?? 'text';
    $rules = (array) ($f['rules'] ?? []);
    $required = in_array('required', $rules, true);
    $max = null;
    foreach ($rules as $rule) {
        if (is_string($rule) && str_starts_with($rule, 'max:')) {
            $max = (int) substr($rule, 4);
        }
    }
    if (in_array($type, ['text', 'textarea'], true) && $max === null) {
        $max = 300;
    }
    $placeholder = $f['placeholder'] ?? '';
    $help = $f['help'] ?? '';
    $id = 'f-'.$name;

    $value = old($name);
    if ($value === null) {
        if ($type === 'json') {
            $value = json_encode($record->{$name} ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } elseif ($type === 'date') {
            $value = optional($record->{$name})->format('Y-m-d');
        } elseif ($type === 'checkbox') {
            $value = $record->exists ? (bool) $record->{$name} : (bool) ($f['default'] ?? false);
        } else {
            $value = $record->{$name} ?? '';
        }
    }
    if ($type === 'color' && ! $value) {
        $value = $f['default'] ?? '#000000';
    }

    $hasError = $errors->has($name) || (in_array($type, ['image', 'video'], true) && $errors->has($name.'_file'));
    $inputType = $type === 'color' ? 'color' : ($type === 'number' ? 'number' : ($type === 'date' ? 'date' : (str_contains($name, 'email') ? 'email' : 'text')));
    $showCounter = in_array($type, ['text', 'textarea'], true) && $max !== null;
@endphp

<div class="crud-field crud-field-{{ $type }} {{ $hasError ? 'has-error' : '' }}"
     data-field-name="{{ $name }}" @if($required) data-required-field @endif>

    @if($type === 'checkbox')
        <div class="crud-switch-row">
            <input type="hidden" name="{{ $name }}" value="0">
            <label class="crud-switch">
                <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="1" @checked($value)>
                <span class="crud-switch-track"></span>
                <span class="crud-switch-text">
                    <strong>{{ $f['label'] }}</strong>
                    @if($help)<small>{{ $help }}</small>@endif
                </span>
            </label>
        </div>
    @else
        <div class="crud-label-row">
            <label class="crud-label" for="{{ $id }}">{{ $f['label'] }}</label>
            @if($required)<span class="crud-required">Wajib</span>@endif
            @if($type === 'json')<span class="crud-tag">{{ !empty($f['editor']) ? 'Tabel input' : 'JSON' }}</span>@endif
            @if($showCounter)
                <span class="crud-count" data-count-for="{{ $id }}">{{ mb_strlen((string) $value) }}/{{ $max }}</span>
            @endif
        </div>

        @if($type === 'json' && !empty($f['editor']))
            <div class="crud-json-editor" data-json-editor="{{ $f['editor'] }}"
                 data-json-options="{{ json_encode($f['options'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                 data-json-legacy-options="{{ json_encode($f['legacy_options'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                 data-json-default-price="{{ $f['default_price'] ?? 0 }}"
                 data-json-default-unit="{{ $f['default_unit'] ?? '' }}">
                <textarea class="crud-json-source" id="{{ $id }}" name="{{ $name }}" data-json-source
                          aria-label="{{ $f['label'] }}">{{ $value }}</textarea>
                <div data-json-editor-ui></div>
            </div>
        @elseif($type === 'textarea' || $type === 'json')
            <textarea class="form-control crud-input {{ $type === 'json' ? 'crud-json' : '' }}"
                      id="{{ $id }}" name="{{ $name }}" rows="{{ $f['rows'] ?? 4 }}"
                      placeholder="{{ $placeholder }}"
                      @if($showCounter) maxlength="{{ $max }}" @endif
                      @if($type === 'json') spellcheck="false" @endif
                      @if($required) required @endif>{{ $value }}</textarea>
        @elseif($type === 'select')
            <select class="form-select crud-input" id="{{ $id }}" name="{{ $name }}" @if($required) required @endif>
                @foreach(($f['options'] ?? []) as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                @endforeach
            </select>
        @elseif($type === 'image')
            @php $previewSrc = $value ? img($value) : ''; @endphp
            <div class="crud-image-field" data-image-field>
                <div class="crud-dropzone" tabindex="0" role="button"
                     aria-label="Unggah {{ mb_strtolower($f['label']) }}: klik untuk memilih file, tarik ke sini, atau tempel gambar"
                     data-dropzone>
                    <input type="file" class="crud-file" name="{{ $name }}_file" accept="image/*" data-image-input>

                    <div class="crud-drop-empty" data-drop-empty @if($previewSrc) hidden @endif>
                        <span class="crud-drop-ico"><i data-lucide="image-plus" class="i"></i></span>
                        <strong>Tarik & lepas gambar di sini</strong>
                        <p>atau <span>pilih dari perangkat</span> — bisa juga tempel dengan <kbd>Ctrl</kbd> + <kbd>V</kbd></p>
                        <small>JPG, PNG, WEBP, atau GIF · maksimal 4 MB</small>
                    </div>

                    <div class="crud-drop-preview" data-drop-preview @if(! $previewSrc) hidden @endif>
                        <img src="{{ $previewSrc }}" alt="Pratinjau {{ $f['label'] }}" data-image-preview>
                        <div class="crud-drop-overlay">
                            <button type="button" class="crud-mini-btn" data-image-browse>
                                <i data-lucide="refresh-cw" class="i"></i> Ganti
                            </button>
                            <button type="button" class="crud-mini-btn is-danger" data-image-remove>
                                <i data-lucide="trash-2" class="i"></i> Hapus
                            </button>
                        </div>
                    </div>

                    <span class="crud-drop-badge" data-image-count>{{ $previewSrc ? 'Gambar tersimpan' : 'Belum ada gambar' }}</span>
                </div>

                <div class="crud-image-path">
                    <label class="crud-path-label" for="{{ $id }}">Path gambar <span>(biasanya tidak perlu diubah)</span></label>
                    <input class="form-control crud-input" type="text" id="{{ $id }}" name="{{ $name }}"
                           value="{{ $value }}" placeholder="assets/images/..." data-image-path>
                </div>

                <p class="crud-error crud-image-error" data-image-error hidden></p>
            </div>
        @elseif($type === 'story')
            @php
                $storyItems = $record->exists ? $record->items : collect();
                $oldItems = old('story_items');
                $rows = is_array($oldItems) ? $oldItems : null;
            @endphp
            <div class="crud-story-field" data-story-field>
                <input type="hidden" name="story_items_submitted" value="1">
                <div class="crud-story-guide">
                    <p><strong>Setiap kartu di bawah adalah satu video cerita.</strong> Untuk menampilkan beberapa video dalam satu judul, klik <em>Tambah video story</em> lalu unggah video berikutnya di kartu baru.</p>
                    <p><strong>Versi HP</strong> hanya untuk video yang sama dalam format vertikal 9:16. Jangan menaruh video lain di kolom tersebut.</p>
                    <p class="crud-story-total" data-story-total>0 video pada cerita ini</p>
                </div>
                <div class="crud-story-list" data-story-list>
                    @if($rows !== null)
                        @foreach($rows as $index => $row)
                            @include('admin.crud._story-item', ['index' => $index, 'item' => null, 'row' => $row])
                        @endforeach
                    @else
                        @foreach($storyItems as $index => $item)
                            @include('admin.crud._story-item', ['index' => $index, 'item' => $item, 'row' => []])
                        @endforeach
                    @endif
                </div>
                <button type="button" class="btn btn-outline-brand btn-sm crud-story-add" data-story-add>
                    <i data-lucide="plus" class="i"></i><span>Tambah video story</span>
                </button>
                <template data-story-template>
                    @include('admin.crud._story-item', ['index' => '__INDEX__', 'item' => null, 'row' => []])
                </template>
                @error('story_items')
                    <p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>
                @enderror
                @foreach($errors->getMessages() as $errorKey => $messages)
                    @if(str_starts_with($errorKey, 'story_items.'))
                        @foreach($messages as $message)
                            <p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>
                        @endforeach
                    @endif
                @endforeach
            </div>
        @elseif($type === 'video')
            <div class="crud-video-field">
                @if($value)
                    <video class="crud-video-preview" controls preload="metadata" @if($record->poster) poster="{{ img($record->poster) }}" @endif>
                        <source src="{{ img($value) }}">
                        Browser Anda tidak mendukung pemutaran video.
                    </video>
                @endif
                <input class="form-control crud-input" type="file" id="{{ $id }}_file" name="{{ $name }}_file"
                       accept="video/mp4,video/webm">
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                <p class="crud-help">Unggah MP4 atau WebM, maksimal 50 MB. Kosongkan jika ingin mempertahankan video saat ini.</p>
            </div>
        @else
            <input class="form-control crud-input" id="{{ $id }}" name="{{ $name }}" type="{{ $inputType }}"
                   value="{{ $value }}" placeholder="{{ $placeholder }}"
                   @if($showCounter) maxlength="{{ $max }}" @endif
                   @if($type === 'number') inputmode="numeric" @endif
                   @if($required) required @endif>
        @endif

        @if($help && $type !== 'checkbox')
            <p class="crud-help">{{ $help }}</p>
        @endif

        @error($name)
            <p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>
        @enderror
        @if($type === 'image')
            @error($name.'_file')
                <p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>
            @enderror
        @endif
        @if($type === 'video')
            @error($name.'_file')
                <p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>
            @enderror
        @endif
    @endif
</div>
