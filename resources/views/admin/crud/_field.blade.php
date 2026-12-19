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
    $asideFields = []; // diisi khusus field gambar yang punya 'aside_fields'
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
    if (in_array($type, ['select', 'range', 'choice', 'icon'], true) && ($value === null || $value === '') && array_key_exists('default', $f)) {
        $value = $f['default'];
    }
    if ($type === 'color' && ! $value) {
        $value = $f['default'] ?? '#000000';
    }

    $hasError = $errors->has($name) || (in_array($type, ['image', 'video'], true) && $errors->has($name.'_file'));
    $inputType = $type === 'color' ? 'color' : ($type === 'number' ? 'number' : ($type === 'date' ? 'date' : (str_contains($name, 'email') ? 'email' : 'text')));
    $showCounter = in_array($type, ['text', 'textarea'], true) && $max !== null
        && empty($f['link_mode']) && empty($f['slug_mode']);
@endphp

<div class="crud-field crud-field-{{ $type }} {{ $hasError ? 'has-error' : '' }} {{ !empty($f['full']) ? 'crud-field-full' : '' }} {{ !empty($f['prominent']) ? 'crud-field-prominent' : '' }} {{ !empty($f['half']) ? 'crud-field-half' : '' }} {{ !empty($f['square']) ? 'crud-field-square' : '' }} {{ !empty($f['aside_fields']) ? 'crud-field-has-aside' : '' }}"
     data-field-name="{{ $name }}" @if($required) data-required-field @endif
     @if(!empty($f['show_when'])) data-show-when="{{ json_encode($f['show_when']) }}" @endif>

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
        @elseif(!empty($f['link_mode']))
            @php $internalOptions = $f['internal_options'] ?? []; $flatInternal = collect($internalOptions)->flatten()->all(); @endphp
            <div class="crud-link-field" data-link-mode data-current-link="{{ $value }}">
                <div class="crud-mode-toggle" role="group" aria-label="Pilihan tautan pemesanan">
                    <button type="button" class="is-active" data-link-set="default" aria-pressed="true">Default</button>
                    <button type="button" data-link-set="internal" aria-pressed="false">Link internal</button>
                    <button type="button" data-link-set="external" aria-pressed="false">Tautan lain</button>
                </div>
                <input type="hidden" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" data-link-value>
                <p class="crud-link-note" data-link-panel="default">Tanpa tautan khusus: tombol pada kartu layanan membuka halaman detail layanan ini.</p>
                <div data-link-panel="internal" hidden>
                    <select class="form-select crud-input" data-link-internal aria-label="Pilih halaman internal">
                        <option value="">— Pilih halaman internal —</option>
                        @if($value && str_starts_with((string) $value, '/') && !in_array((string) $value, array_keys(collect($internalOptions)->collapse()->all()), true))
                            <option value="{{ $value }}" selected>{{ $value }} (tersimpan saat ini)</option>
                        @endif
                        @foreach($internalOptions as $groupLabel => $groupOptions)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach($groupOptions as $optionValue => $optionLabel)
                                    <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }} ({{ $optionValue }})</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div data-link-panel="external" hidden>
                    <input type="url" class="form-control crud-input" data-link-external
                           placeholder="{{ $placeholder }}" inputmode="url" autocomplete="off" spellcheck="false">
                    <p class="crud-help">Hanya tautan aman yang diawali <strong>https://</strong> (misalnya WhatsApp atau Google Maps). Tautan http://, javascript:, dan sejenisnya ditolak.</p>
                    <p class="crud-error" data-link-error hidden>Tautan harus diawali https://</p>
                </div>
            </div>
        @elseif(!empty($f['slug_mode']))
            @php $slugPrefix = $f['slug_prefix'] ?? '/'; @endphp
            <div class="crud-slug-field" data-slug-mode data-current-slug="{{ $value }}" data-slug-prefix="{{ $slugPrefix }}">
                @if($f['slug_toggle'] ?? true)
                    <div class="crud-mode-toggle" role="group" aria-label="Pilihan slug">
                        <button type="button" class="is-active" data-slug-set="auto" aria-pressed="true">Otomatis</button>
                        <button type="button" data-slug-set="manual" aria-pressed="false">Manual</button>
                    </div>
                @endif
                <div class="crud-slug-auto" data-slug-auto>
                    <span class="crud-slug-text" data-slug-text>{{ $value ? $slugPrefix.$value : '—' }}</span>
                    <button type="button" class="crud-slug-pencil" data-slug-pencil title="Edit slug manual" aria-label="Edit slug manual">
                        <i data-lucide="pencil" class="i"></i>
                    </button>
                </div>
                <div class="crud-slug-inputwrap" data-slug-inputwrap hidden>
                    <input class="form-control crud-input" id="{{ $id }}" name="{{ $name }}" type="text"
                           value="{{ $value }}" placeholder="{{ $placeholder }}" maxlength="{{ $max }}"
                           autocomplete="off" spellcheck="false" data-slug-input>
                    @unless($f['slug_toggle'] ?? true)
                        <button type="button" class="crud-slug-reset" data-slug-set="auto" title="Kembali ke slug otomatis" aria-label="Kembali ke slug otomatis">
                            <i data-lucide="rotate-ccw" class="i"></i><span>Otomatis</span>
                        </button>
                    @endunless
                </div>
            </div>
        @elseif($type === 'textarea' || $type === 'json')
            <textarea class="form-control crud-input {{ $type === 'json' ? 'crud-json' : '' }}"
                      id="{{ $id }}" name="{{ $name }}" rows="{{ $f['rows'] ?? 4 }}"
                      placeholder="{{ $placeholder }}"
                      @if($showCounter) maxlength="{{ $max }}" @endif
                      @if($type === 'json') spellcheck="false" @endif
                      @if($required) required @endif>{{ $value }}</textarea>
        @elseif($type === 'select' && !empty($f['searchable']))
            @php
                $selectedComboLabel = '';
                foreach (($f['options'] ?? []) as $optionValue => $optionLabel) {
                    if ((string) $value === (string) $optionValue) { $selectedComboLabel = $optionLabel; }
                }
            @endphp
            <div class="crud-combobox" data-combobox>
                <div class="crud-combo-control">
                    <input type="text" class="form-control crud-input" data-combo-input
                           placeholder="Cari {{ mb_strtolower($f['label']) }}…" role="combobox"
                           aria-expanded="false" aria-autocomplete="list" autocomplete="off"
                           value="{{ $selectedComboLabel }}">
                    <button type="button" class="crud-combo-toggle" data-combo-toggle aria-label="Tampilkan semua pilihan">
                        <i data-lucide="chevron-down" class="i"></i>
                    </button>
                </div>
                <select class="crud-combo-select" id="{{ $id }}" name="{{ $name }}" data-combo-select @if($required) required @endif>
                    @foreach(($f['options'] ?? []) as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
                <ul class="crud-combo-list" data-combo-list hidden></ul>
            </div>
        @elseif($type === 'select')
            <select class="form-select crud-input" id="{{ $id }}" name="{{ $name }}" @if($required) required @endif>
                @foreach(($f['options'] ?? []) as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                @endforeach
            </select>
        @elseif($type === 'choice')
            <div class="crud-choice" role="radiogroup" aria-label="{{ $f['label'] }}">
                @foreach(($f['options'] ?? []) as $optionValue => $option)
                    @php $option = is_array($option) ? $option : ['label' => $option]; @endphp
                    <label class="crud-choice-opt">
                        <input type="radio" name="{{ $name }}" value="{{ $optionValue }}" @if($loop->first) id="{{ $id }}" @endif
                               @checked((string) $value === (string) $optionValue)>
                        <span>
                            @if(!empty($option['icon']))<i data-lucide="{{ $option['icon'] }}" class="i"></i>@endif
                            {{ $option['label'] }}
                        </span>
                    </label>
                @endforeach
            </div>
        @elseif($type === 'icon')
            <div class="crud-icon-field" data-icon-field>
                <div class="crud-icon-control">
                    <span class="crud-icon-preview" data-icon-preview aria-hidden="true"><i data-lucide="{{ $value ?: 'layers' }}" class="i"></i></span>
                    <input class="form-control crud-input" id="{{ $id }}" name="{{ $name }}" type="text" value="{{ $value }}"
                           placeholder="mis. printer" autocomplete="off" spellcheck="false" data-icon-input @if($required) required @endif>
                </div>
                <p class="crud-error" data-icon-error hidden>Nama ikon tidak dikenali; di situs ikon akan kosong. Pilih dari daftar di bawah.</p>
                @if(!empty($f['suggestions']))
                    <div class="crud-icon-picks" role="group" aria-label="Pilihan ikon">
                        @foreach($f['suggestions'] as $iconName)
                            <button type="button" class="crud-icon-pick" data-icon-pick="{{ $iconName }}" title="{{ $iconName }}" aria-label="Ikon {{ $iconName }}">
                                <i data-lucide="{{ $iconName }}" class="i"></i>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        @elseif($type === 'range')
            <div class="crud-range" data-range data-suffix="{{ $f['suffix'] ?? '' }}">
                <input type="range" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}"
                       min="{{ $f['min'] ?? 0 }}" max="{{ $f['max'] ?? 100 }}" step="{{ $f['step'] ?? 1 }}" data-range-input>
                <output for="{{ $id }}" data-range-output>{{ $value }}{{ $f['suffix'] ?? '' }}</output>
            </div>
        @elseif($type === 'image')
            @php
                $previewSrc = $value ? img($value) : '';
                $savedFile = $value && ! preg_match('#^https?://#i', (string) $value) ? public_path(ltrim((string) $value, '/')) : null;
                $savedBytes = $savedFile && is_file($savedFile) ? filesize($savedFile) : 0;
                // Field lain (mis. teks alternatif) yang ditaruh di samping kotak gambar.
                $asideFields = array_values(array_filter($f['aside_fields'] ?? [], fn ($n) => isset($fieldMap[$n])));
            @endphp
            <div class="crud-image-field {{ $asideFields ? 'crud-image-layout' : '' }}" data-image-field data-saved-bytes="{{ $savedBytes }}">
                @if($asideFields)<div class="crud-image-main">@endif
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
                @if($asideFields)</div><div class="crud-image-side">@endif

                <div class="crud-image-path">
                    <span class="crud-path-label">Path gambar <span>(biasanya tidak perlu diubah)</span></span>
                    {{-- Nilai tetap dikirim lewat input tersembunyi; admin cukup mengunggah atau menghapus gambar. --}}
                    <input type="hidden" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" data-image-path>
                    <p class="crud-path-value" data-image-path-text>{{ $value ?: 'Belum ada gambar' }}</p>
                </div>

                <p class="crud-error crud-image-error" data-image-error hidden></p>
                @if($asideFields)
                    @if($help)<p class="crud-help">{{ $help }}</p>@endif
                    @error($name.'_file')
                        <p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>
                    @enderror
                    @foreach($asideFields as $asideName)
                        @include('admin.crud._field', ['f' => $fieldMap[$asideName], 'record' => $record])
                    @endforeach
                    </div>
                @endif
            </div>
        @elseif($type === 'story')
            @php
                $storyItems = $record->exists ? $record->items : collect();
                $oldItems = old('story_items');
                $rows = is_array($oldItems) ? $oldItems : null;
                $storyCount = $rows !== null ? count($rows) : $storyItems->count();
            @endphp
            <div class="crud-story-field" data-story-field>
                <input type="hidden" name="story_items_submitted" value="1">
                <div class="crud-story-toolbar">
                    <p class="crud-story-hint">Klik kotak story untuk mengubah media, caption, atau status. Klik tombol <strong>+</strong> untuk menambah story.</p>
                    <span class="crud-story-total" data-story-total>{{ $storyCount }} story</span>
                </div>

                <div class="crud-story-row">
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
                    <button type="button" class="crud-story-tile crud-story-add" data-story-add title="Tambah story" aria-label="Tambah story">
                        <i data-lucide="plus" class="i"></i>
                        <span>Tambah</span>
                    </button>
                </div>

                <template data-story-template>
                    @include('admin.crud._story-item', ['index' => '__INDEX__', 'item' => null, 'row' => []])
                </template>

                <div class="crud-story-modal" data-story-modal hidden>
                    <div class="crud-story-backdrop" data-story-close-modal></div>
                    <div class="crud-story-dialog" role="dialog" aria-modal="true" aria-labelledby="crud-story-title">
                        <div class="crud-story-dialog-head">
                            <div>
                                <span class="crud-step">Story</span>
                                <h3 id="crud-story-title" data-story-modal-title>Tambah story</h3>
                            </div>
                            <button type="button" class="crud-mini-btn" data-story-close-modal aria-label="Tutup">
                                <i data-lucide="x" class="i"></i>
                            </button>
                        </div>

                        <div class="crud-story-dialog-body">
                            <div class="crud-story-preview" data-story-preview>
                                <img alt="Pratinjau story" data-story-preview-img hidden>
                                <video controls playsinline data-story-preview-video hidden></video>
                                <span class="crud-story-preview-empty" data-story-preview-empty>
                                    <i data-lucide="image-plus" class="i"></i>
                                    <small>Belum ada media</small>
                                </span>
                            </div>

                            <div class="crud-story-fields">
                                <div class="crud-story-media">
                                    <span class="crud-story-input-label">Media (gambar/video)</span>
                                    <div class="crud-story-drop" data-story-dropzone tabindex="0" role="button"
                                         aria-label="Unggah media story: klik untuk memilih file, tarik ke sini, atau tempel dari clipboard">
                                        <input class="crud-file" type="file" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" data-story-modal-file>
                                        <span class="crud-story-drop-ico"><i data-lucide="upload-cloud" class="i"></i></span>
                                        <span class="crud-story-drop-text" data-story-drop-text>Tarik &amp; lepas, tempel, atau <strong>pilih file</strong></span>
                                        <small>JPG, PNG, WEBP, GIF maks 4 MB · MP4 atau WebM maks 50 MB</small>
                                    </div>
                                </div>
                                <label class="crud-story-input">
                                    <span>Caption</span>
                                    <textarea class="form-control crud-input" rows="3" maxlength="200"
                                              placeholder="Contoh: Proses cetak paperbag" data-story-modal-caption></textarea>
                                </label>
                                <div class="crud-story-input">
                                    <span>Status</span>
                                    <label class="crud-switch">
                                        <input type="checkbox" role="switch" data-story-modal-active checked>
                                        <span class="crud-switch-track" aria-hidden="true"></span>
                                        <span class="crud-switch-label" data-story-modal-active-label>Tampil</span>
                                    </label>
                                </div>
                                <p class="crud-error" data-story-modal-error hidden>Pilih gambar atau video terlebih dahulu.</p>
                            </div>
                        </div>

                        <div class="crud-story-dialog-foot">
                            <button type="button" class="crud-mini-btn is-danger" data-story-modal-remove>Hapus story</button>
                            <span class="crud-story-foot-spacer"></span>
                            <button type="button" class="btn btn-outline-brand btn-sm" data-story-close-modal>Batal</button>
                            <button type="button" class="btn btn-brand btn-sm" data-story-modal-save>Simpan story</button>
                        </div>
                    </div>
                </div>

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
            @php
                $videoMaxKb = $f['max_kb'] ?? 51200;
                $savedVideo = $value && ! preg_match('#^https?://#i', (string) $value) ? public_path(ltrim((string) $value, '/')) : null;
                $savedVideoBytes = $savedVideo && is_file($savedVideo) ? filesize($savedVideo) : 0;
            @endphp
            <div class="crud-video-field" data-video-field data-max-kb="{{ $videoMaxKb }}" data-saved-bytes="{{ $savedVideoBytes }}">
                <video class="crud-video-preview" controls muted playsinline preload="metadata" data-video-preview-el
                       @if($value) src="{{ img($value) }}" @else hidden @endif></video>
                <input class="form-control crud-input" type="file" id="{{ $id }}" name="{{ $name }}_file"
                       accept="video/mp4,video/webm" data-video-input>
                <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-video-path>
                <button type="button" class="crud-mini-btn is-danger crud-video-remove" data-video-remove @if(! $value) hidden @endif>
                    <i data-lucide="trash-2" class="i"></i> Hapus video
                </button>
                <p class="crud-error" data-video-error hidden></p>
                <p class="crud-help">MP4 atau WebM, maksimal {{ intdiv($videoMaxKb, 1024) }} MB.</p>
            </div>
        @else
            <input class="form-control crud-input" id="{{ $id }}" name="{{ $name }}" type="{{ $inputType }}"
                   value="{{ $value }}" placeholder="{{ $placeholder }}"
                   @if($showCounter) maxlength="{{ $max }}" @endif
                   @if($type === 'number') inputmode="numeric" @endif
                   @if($required) required @endif>
        @endif

        @if($help && $type !== 'checkbox' && empty($asideFields))
            <p class="crud-help">{{ $help }}</p>
        @endif

        @error($name)
            <p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>
        @enderror
        @if($type === 'image' && empty($asideFields))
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
