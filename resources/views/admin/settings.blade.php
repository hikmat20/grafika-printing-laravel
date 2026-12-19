@extends('admin.layout')
@section('title', 'Pengaturan Situs')

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-settings.css') }}">
@endpush

@section('content')
<div class="settings-page">
    <header class="settings-hero">
        <div class="settings-hero-text">
            <span class="page-eyebrow"><i data-lucide="settings-2" class="i"></i> Pengaturan</span>
            <h1>Pengaturan Situs</h1>
            <p>Kelola profil usaha dengan mudah. Setiap bagian punya tombol <strong>Pratinjau</strong> agar Anda bisa melihat contoh tampilannya sebelum menyimpan.</p>
        </div>
        <div class="settings-hero-actions">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-outline-brand">
                <i data-lucide="external-link" class="i"></i> Lihat situs
            </a>
            <button type="submit" form="settings-form" class="btn btn-brand">
                <i data-lucide="save" class="i"></i> Simpan
            </button>
        </div>
    </header>

    <div class="settings-grid">
        <form id="settings-form" class="settings-form" method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" novalidate>
            @csrf @method('PUT')

            @foreach($sections as $index => $section)
                <section class="set-card" id="sec-{{ $section['id'] }}">
                    <div class="set-card-head">
                        <span class="set-ico"><i data-lucide="{{ $section['icon'] }}" class="i"></i></span>
                        <div class="set-title">
                            <span class="set-step">Bagian {{ $index + 1 }}</span>
                            <h2>{{ $section['title'] }}</h2>
                            <p>{{ $section['desc'] }}</p>
                        </div>
                        <button type="button" class="set-preview-btn" data-preview="{{ $section['id'] }}">
                            <i data-lucide="eye" class="i"></i><span>Pratinjau</span>
                        </button>
                    </div>

                    <div class="set-card-body">
                        @if($section['id'] === 'notifikasi')
                            <div class="notif-channels">
                                @foreach($channels as $name => $on)
                                    <span class="notif-chip {{ $on ? 'is-on' : '' }}">
                                        <span class="dot"></span>{{ $name }}
                                        <small>{{ $on ? 'aktif' : 'belum diatur' }}</small>
                                    </span>
                                @endforeach
                            </div>
                            <p class="set-help mb-4">Token dan server email diatur di file <code>.env</code> server, bukan di halaman ini.</p>

                            <div class="set-field {{ $errors->has('notify_email') ? 'has-error' : '' }}">
                                <div class="set-label-row"><label for="notify_email">Email penerima notifikasi</label></div>
                                <div class="set-input-wrap with-icon">
                                    <i data-lucide="mail" class="set-input-ico"></i>
                                    <input class="form-control set-input" type="email" id="notify_email" name="notify_email"
                                           value="{{ old('notify_email', $notify['email']) }}" placeholder="admin@usahakamu.com"
                                           maxlength="150" data-mask="email">
                                </div>
                                <p class="set-help">Alamat yang menerima pemberitahuan pesanan/pesan baru. Boleh dikosongkan.</p>
                                @error('notify_email')<p class="set-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                            </div>

                            <div class="set-field {{ $errors->has('notify_whatsapp') ? 'has-error' : '' }}">
                                <div class="set-label-row"><label for="notify_whatsapp">WhatsApp admin penerima notifikasi</label></div>
                                <div class="set-input-wrap with-icon">
                                    <i data-lucide="message-circle" class="set-input-ico"></i>
                                    <input class="form-control set-input" type="tel" id="notify_whatsapp" name="notify_whatsapp"
                                           value="{{ old('notify_whatsapp', $notify['whatsapp']) }}" placeholder="0812-3456-7890"
                                           maxlength="30" data-mask="wa">
                                </div>
                                <p class="set-help">Nomor yang menerima ringkasan pesanan baru. Sama seperti WhatsApp toko, boleh 08xx atau 628xx.</p>
                                @error('notify_whatsapp')<p class="set-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                            </div>

                            <div class="switch-row">
                                <input type="hidden" name="notify_customer_status" value="0">
                                <label class="switch">
                                    <input type="checkbox" name="notify_customer_status" value="1" @checked(old('notify_customer_status', $notify['customer_status']))>
                                    <span class="switch-track"></span>
                                    <span class="switch-text">Kirim WhatsApp ke pelanggan setiap status pesanan berubah</span>
                                </label>
                            </div>
                        @elseif(!empty($section['palette']))
                            @php
                                $initialPalette = $selectedPalette ?: $palettes[0]['id'];
                                $customPalettesJson = old('custom_palettes_json', json_encode($customPalettes));
                            @endphp
                            <div class="palette-settings" data-palette-picker>
                                <input type="hidden" name="palette_id" value="{{ old('palette_id', $initialPalette) }}" data-palette-id>
                                <input type="hidden" name="custom_palettes_json" value="{{ $customPalettesJson }}" data-custom-palettes-json>

                                <div class="palette-intro">
                                    <span class="palette-intro-icon"><i data-lucide="paintbrush" class="i"></i></span>
                                    <div>
                                        <strong>Pilih warna brand untuk situs</strong>
                                        <p>Palet mengubah warna tombol, tautan, aksen, dan latar tema. Pilihan diterapkan ke situs setelah disimpan.</p>
                                    </div>
                                </div>

                                <div class="palette-grid" aria-label="10 palet warna bawaan">
                                    @foreach($palettes as $palette)
                                        <button type="button"
                                                class="palette-option {{ $initialPalette === $palette['id'] ? 'is-selected' : '' }}"
                                                data-palette-option data-palette-id="{{ $palette['id'] }}"
                                                data-primary="{{ $palette['primary'] }}" data-accent="{{ $palette['accent'] }}"
                                                aria-pressed="{{ $initialPalette === $palette['id'] ? 'true' : 'false' }}">
                                            <span class="palette-swatch">
                                                <i style="background:{{ $palette['primary'] }}"></i>
                                                <i style="background:{{ $palette['accent'] }}"></i>
                                            </span>
                                            <span class="palette-option-copy">
                                                <strong>{{ $palette['name'] }}</strong>
                                                <small>{{ $palette['primary'] }} · {{ $palette['accent'] }}</small>
                                            </span>
                                            <i data-lucide="check" class="i palette-check"></i>
                                        </button>
                                    @endforeach
                                </div>

                                <div class="palette-custom-block">
                                    <div class="palette-custom-head">
                                        <div>
                                            <strong>Palet custom Anda</strong>
                                            <p>Buat kombinasi warna brand sendiri, lalu simpan agar bisa dipakai kembali.</p>
                                        </div>
                                        <span class="palette-custom-count"><strong data-custom-palette-count>{{ count($customPalettes) }}</strong>/20</span>
                                    </div>
                                    <div class="palette-grid palette-custom-list" data-custom-palette-list></div>

                                    <div class="palette-builder">
                                        <div class="palette-builder-field palette-builder-name">
                                            <label for="custom_palette_name">Nama palet</label>
                                            <input class="form-control set-input" id="custom_palette_name" type="text"
                                                   maxlength="40" placeholder="Contoh: Warna toko saya" data-custom-palette-name>
                                        </div>
                                        <label class="palette-color-field" for="custom_palette_primary">
                                            <span>Warna utama</span>
                                            <input id="custom_palette_primary" type="color" value="#1A6FEB" data-custom-palette-primary>
                                        </label>
                                        <label class="palette-color-field" for="custom_palette_accent">
                                            <span>Warna aksen</span>
                                            <input id="custom_palette_accent" type="color" value="#FFC21A" data-custom-palette-accent>
                                        </label>
                                        <button class="btn btn-outline-brand palette-add-button" type="button" data-add-custom-palette>
                                            <i data-lucide="plus" class="i"></i> Tambahkan palet
                                        </button>
                                    </div>
                                    <p class="palette-builder-error" data-custom-palette-error hidden></p>
                                </div>

                                <div class="palette-demo" data-palette-demo>
                                    <div class="palette-demo-copy">
                                        <span class="palette-demo-eyebrow">Pratinjau warna</span>
                                        <strong>Begini aksen warna tampil di situs</strong>
                                        <small>Contoh tombol, tautan, dan kartu dengan palet terpilih.</small>
                                    </div>
                                    <div class="palette-demo-actions">
                                        <span class="palette-demo-link">Lihat layanan <i data-lucide="arrow-right" class="i"></i></span>
                                        <span class="palette-demo-button">Pesan sekarang</span>
                                    </div>
                                </div>

                                @error('palette_id')<p class="set-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                                @error('custom_palettes_json')<p class="set-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                            </div>
                        @elseif(!empty($section['hours']))
                            <div class="hours-list">
                                @foreach($dayLabels as $en => $label)
                                    @php $row = $hours[$en] ?? ['opens' => '08:00', 'closes' => '21:00', 'closed' => false]; @endphp
                                    <div class="hours-row" data-hours-row>
                                        <div class="hours-day">{{ $label }}</div>
                                        <div class="hours-times">
                                            <label class="hours-time">
                                                <span class="visually-hidden">Jam buka {{ $label }}</span>
                                                <span class="hours-time-tag">Buka</span>
                                                <input type="time" class="form-control set-input" name="hours[{{ $en }}][opens]"
                                                       value="{{ old('hours.'.$en.'.opens', $row['opens']) }}" @disabled($row['closed']) data-hours-open>
                                            </label>
                                            <span class="hours-dash">–</span>
                                            <label class="hours-time">
                                                <span class="visually-hidden">Jam tutup {{ $label }}</span>
                                                <input type="time" class="form-control set-input" name="hours[{{ $en }}][closes]"
                                                       value="{{ old('hours.'.$en.'.closes', $row['closes']) }}" @disabled($row['closed']) data-hours-close>
                                            </label>
                                        </div>
                                        <label class="hours-closed">
                                            <input type="checkbox" name="hours[{{ $en }}][closed]" value="1"
                                                   @checked(old('hours.'.$en.'.closed', $row['closed'])) data-hours-check>
                                            <span>Tutup</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            <div class="hours-foot">
                                <div class="hours-summary">
                                    <i data-lucide="clock" class="i"></i>
                                    <span>Ringkasan otomatis:</span> <strong data-hours-summary>—</strong>
                                </div>
                                <span class="set-help">Centang <strong>Tutup</strong> untuk hari libur.</span>
                            </div>
                            @error('hours')<p class="set-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                        @else
                            @foreach($section['fields'] as $path)
                                @php
                                    $id = str_replace('.', '_', $path);
                                    $meta = $fields[$path];
                                    $value = old($id, $values[$path] ?? '');
                                    $max = null;
                                    foreach ((array) $meta['rules'] as $rule) {
                                        if (str_starts_with($rule, 'max:')) { $max = (int) substr($rule, 4); }
                                    }
                                    $type = $meta['type'] ?? 'text';
                                    $required = in_array('required', (array) $meta['rules']);
                                    $complete = !empty($meta['completion']);
                                @endphp
                                <div class="set-field {{ $errors->has($id) ? 'has-error' : '' }}">
                                    <div class="set-label-row">
                                        <label for="{{ $id }}">{{ $meta['label'] }}</label>
                                        @if($required)<span class="set-required">Wajib</span>@endif
                                        @if($max)<span class="set-count" data-count-for="{{ $id }}">{{ mb_strlen((string) $value) }}/{{ $max }}</span>@endif
                                    </div>

                                    @if($type === 'select')
                                        <select class="form-select set-input" id="{{ $id }}" name="{{ $id }}"
                                                @if($required) data-required @endif
                                                data-field="{{ $path }}" @if($complete) data-completion @endif>
                                            @foreach(($meta['options'] ?? []) as $optionValue => $optionLabel)
                                                <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                            @endforeach
                                        </select>
                                    @elseif($type === 'textarea')
                                        <textarea class="form-control set-input" id="{{ $id }}" name="{{ $id }}" rows="{{ $meta['rows'] ?? 3 }}"
                                                  placeholder="{{ $meta['placeholder'] ?? '' }}" @if($max) maxlength="{{ $max }}" @endif
                                                  @if($required) data-required @endif
                                                  data-field="{{ $path }}" @if($complete) data-completion @endif>{{ $value }}</textarea>
                                    @else
                                        <div class="set-input-wrap {{ in_array($type, ['tel', 'email', 'url']) ? 'with-icon' : '' }}">
                                            @if($type === 'tel')<i data-lucide="phone" class="set-input-ico"></i>
                                            @elseif($type === 'email')<i data-lucide="mail" class="set-input-ico"></i>
                                            @elseif($type === 'url')<i data-lucide="link" class="set-input-ico"></i>
                                            @endif
                                            <input class="form-control set-input" type="{{ $type }}" id="{{ $id }}" name="{{ $id }}"
                                                   value="{{ $value }}" placeholder="{{ $meta['placeholder'] ?? '' }}"
                                                   @if($max) maxlength="{{ $max }}" @endif
                                                   @if($required) data-required @endif
                                                   @if(!empty($meta['mask'])) data-mask="{{ $meta['mask'] }}" @endif
                                                   data-field="{{ $path }}" @if($complete) data-completion @endif>
                                        </div>
                                    @endif

                                    @if(!empty($meta['help']))<p class="set-help">{{ $meta['help'] }}</p>@endif
                                    @error($id)<p class="set-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                                </div>
                            @endforeach
                            @if($section['id'] === 'identitas')
                                @php $brandLogo = setting('tenant.logo'); @endphp
                                <div class="set-field set-brand-logo {{ $errors->has('logo_file') ? 'has-error' : '' }}">
                                    <div class="set-label-row">
                                        <label for="logo_file">Logo brand</label>
                                        <span class="set-tag">Opsional</span>
                                    </div>
                                    <div class="brand-logo-upload">
                                        <div class="brand-logo-preview">
                                            <img src="{{ $brandLogo ? img($brandLogo) : asset('assets/images/logo/logo-mark.svg') }}"
                                                 alt="Pratinjau logo brand" data-brand-logo-preview
                                                 data-default-src="{{ $brandLogo ? img($brandLogo) : asset('assets/images/logo/logo-mark.svg') }}"
                                                 data-fallback-src="{{ asset('assets/images/logo/logo-mark.svg') }}">
                                        </div>
                                        <div class="brand-logo-controls" tabindex="0" role="group"
                                             aria-label="Area unggah logo: tarik file gambar ke sini atau fokuskan area lalu tempel gambar"
                                             data-brand-logo-drop>
                                            <input class="brand-logo-file" type="file" id="logo_file" name="logo_file"
                                                   accept="image/png,image/jpeg,image/webp" aria-label="Pilih file logo"
                                                   data-brand-logo-file>
                                            <span class="brand-logo-upload-icon"><i data-lucide="image-up" class="i"></i></span>
                                            <strong>Tarik & lepas logo ke sini</strong>
                                            <span class="brand-logo-upload-or">atau pilih file dari perangkat</span>
                                            <button type="button" class="btn btn-outline-brand brand-logo-browse" data-brand-logo-browse>
                                                <i data-lucide="folder-open" class="i"></i> Pilih logo
                                            </button>
                                            <span class="brand-logo-paste-hint"><i data-lucide="clipboard" class="i"></i> Fokuskan area ini, lalu tekan <kbd>Ctrl</kbd> + <kbd>V</kbd></span>
                                            <p class="set-help">PNG, JPG, atau WEBP · maksimal 3 MB. Logo digunakan di header situs, sidebar admin, favicon, dan ikon layar utama.</p>
                                            <p class="set-error brand-logo-upload-error" data-brand-logo-error hidden></p>
                                            @if($brandLogo)
                                                <label class="brand-logo-remove">
                                                    <input type="checkbox" name="remove_logo" value="1" data-remove-brand-logo>
                                                    <span>Hapus logo unggahan dan gunakan logo bawaan</span>
                                                </label>
                                            @endif
                                            @error('logo_file')<p class="set-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>
                </section>
            @endforeach
        </form>

        <aside class="settings-side">
            <div class="side-card completion-card">
                <div class="completion-ring" style="--pct: {{ $completion['percent'] }}" data-completion-ring>
                    <span data-completion-percent>{{ $completion['percent'] }}%</span>
                </div>
                <div>
                    <h3>Kelengkapan profil</h3>
                    <p><strong data-completion-filled>{{ $completion['filled'] }}</strong> dari {{ $completion['total'] }} info penting sudah terisi.</p>
                    <div class="completion-bar"><span style="width: {{ $completion['percent'] }}%" data-completion-bar></span></div>
                </div>
            </div>

            <div class="side-card">
                <h3><i data-lucide="lightbulb" class="i"></i> Tips cepat</h3>
                <ul class="tips-list">
                    <li>Pakai nomor WhatsApp yang aktif — semua pesanan masuk ke sana.</li>
                    <li>Alamat lengkap memudahkan pembeli memilih “ambil di toko”.</li>
                    <li>Klik <strong>Pratinjau</strong> di tiap bagian untuk melihat contohnya.</li>
                    <li>Isian bertanda <span class="set-required">Wajib</span> harus diisi.</li>
                </ul>
            </div>

            <div class="side-card side-card-soft">
                <h3>Sudah selesai?</h3>
                <p>Simpan perubahan, lalu cek hasilnya langsung di situs.</p>
                <a class="btn btn-outline-brand w-100" href="{{ route('home') }}" target="_blank" rel="noopener">
                    <i data-lucide="external-link" class="i"></i> Buka situs
                </a>
            </div>
        </aside>
    </div>

    <div class="save-bar">
        <div class="save-bar-text">
            <i data-lucide="info" class="i"></i>
            <span data-save-hint>Tidak ada perubahan baru.</span>
        </div>
        <div class="save-bar-actions">
            <button type="reset" form="settings-form" class="btn btn-outline-brand">Reset</button>
            <button type="submit" form="settings-form" class="btn btn-brand"><i data-lucide="save" class="i"></i> Simpan perubahan</button>
        </div>
    </div>
</div>

<div class="set-modal" id="preview-modal" hidden
     data-logo="{{ setting('tenant.logo') ? img(setting('tenant.logo')) : asset('assets/images/logo/logo-mark.svg') }}"
     data-domain="{{ setting('tenant.domain', config('app.url')) }}">
    <div class="set-modal-backdrop" data-close-preview></div>
    <div class="set-modal-panel" role="dialog" aria-modal="true" aria-labelledby="preview-title">
        <div class="set-modal-bar">
            <span class="set-modal-dots"><i></i><i></i><i></i></span>
            <span class="set-modal-url" data-preview-url>smartprinting.example</span>
            <button type="button" class="set-modal-close" data-close-preview aria-label="Tutup pratinjau">
                <i data-lucide="x" class="i"></i>
            </button>
        </div>
        <div class="set-modal-body">
            <div class="set-modal-heading">
                <h3 id="preview-title">Pratinjau</h3>
                <p data-preview-desc>Contoh tampilan di situs.</p>
            </div>
            <div id="preview-content" class="preview-content"></div>
            <p class="set-modal-note"><i data-lucide="info" class="i"></i> Ini pratinjau perkiraan; tampilan final mengikuti tema dan ukuran layar.</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/admin-settings.js') }}"></script>
@endpush
