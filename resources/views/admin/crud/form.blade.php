@extends('admin.layout')
@section('title', ($record->exists ? 'Ubah ' : 'Tambah ').$singular)

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-crud.css') }}">
@endpush

@section('content')
@php
    $action = $record->exists ? route("admin.$route.update", $record->getKey()) : route("admin.$route.store");
    $requiredCount = collect($fields)->filter(fn ($field) => in_array('required', (array) ($field['rules'] ?? []), true))->count();
    $previewTitle = $record->exists ? 'Ubah '.$singular : 'Tambah '.$singular;
    // Field yang dirender di samping field lain (mis. teks alternatif di sebelah gambar) tidak diulang di daftar kartu.
    $nestedFields = collect($fields)->pluck('aside_fields')->flatten()->filter()->all();
@endphp

<div class="crud-page crud-form-page"
     data-preview-kind="{{ $previewKind }}"
     data-preview-title="{{ $previewTitle }}"
     data-preview-url="{{ $previewUrl }}"
     data-record-id="{{ $record->getKey() }}"
     data-brand="{{ setting('tenant.name', config('app.name')) }}"
     data-seo-city="{{ setting('tenant.city', '') }}"
     data-seo-meta="{{ json_encode($seoMeta) }}"
     data-record-pricing="{{ json_encode($rowDetailModal ? ($record->pricing ?? []) : []) }}"
     data-image-base="{{ rtrim(asset('/'), '/').'/' }}"
     data-image-fallback="{{ asset('assets/images/general/hero.svg') }}">

    <header class="crud-hero">
        <div class="crud-hero-text">
            <a class="crud-back" href="{{ route("admin.$route.index") }}">
                <i data-lucide="arrow-left" class="i"></i> Kembali ke {{ $title }}
            </a>
            <h1>{{ $record->exists ? 'Ubah' : 'Tambah' }} {{ $singular }}</h1>
            <p>Isi bagian-bagian di bawah ini. Tanda <span class="crud-required">Wajib</span> harus diisi sebelum bisa disimpan.</p>
        </div>
        <div class="crud-hero-actions">
            <button type="button" class="btn btn-outline-brand" data-open-preview>
                <i data-lucide="eye" class="i"></i><span>Pratinjau hasil</span>
            </button>
            @if($rowDetailModal)
                <button type="button" class="btn btn-outline-brand" data-open-detail aria-haspopup="dialog">
                    <i data-lucide="file-search" class="i"></i><span>Lihat detail</span>
                </button>
            @endif
            <button type="submit" form="crud-form" class="btn btn-brand">
                <i data-lucide="save" class="i"></i><span>Simpan</span>
            </button>
        </div>
    </header>

    @if($rowDetailModal)
        <div class="crud-price-alert" data-price-alert role="alert" hidden>
            <i data-lucide="alert-triangle" class="i"></i>
            <div>
                <strong>Harga tampilan dan hitungan keranjang belum konsisten</strong>
                <ul data-price-alert-list></ul>
            </div>
        </div>
    @endif

    <form id="crud-form" class="crud-form-layout" method="post" enctype="multipart/form-data"
          action="{{ $action }}" data-crud-form>
        @csrf
        @if($record->exists) @method('PUT') @endif

        <div class="crud-form-main">
            @foreach($sections as $index => $section)
                <section class="crud-card crud-section {{ ! empty($section['collapsible']) ? 'is-collapsible' : '' }}"
                         id="sec-{{ $section['id'] }}">
                    <div class="crud-section-head">
                        <span class="crud-section-ico"><i data-lucide="{{ $section['icon'] ?? 'file-text' }}" class="i"></i></span>
                        <div class="crud-section-title">
                            <span class="crud-step">Bagian {{ $index + 1 }}</span>
                            <h2>{{ $section['title'] }}</h2>
                            @if(! empty($section['desc']))<p>{{ $section['desc'] }}</p>@endif
                        </div>
                        @if(! empty($section['collapsible']))
                            <button type="button" class="crud-collapse" data-toggle-section aria-expanded="false">
                                <span>Buka</span><i data-lucide="chevron-down" class="i"></i>
                            </button>
                        @endif
                    </div>

                    <div class="crud-section-body" @if(! empty($section['collapsible'])) hidden @endif>
                        @if(! empty($section['tabs']))
                            <div class="crud-tabs" data-tabs-root>
                                <div class="crud-tab-list" role="tablist" aria-label="{{ $section['title'] }}">
                                    @foreach($section['tabs'] as $tab)
                                        <button type="button" class="crud-tab {{ $loop->first ? 'is-active' : '' }}" role="tab"
                                                id="tab-{{ $tab['id'] }}" aria-controls="panel-{{ $tab['id'] }}"
                                                aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}"
                                                data-tab-btn="{{ $tab['id'] }}" @if(! empty($tab['mode_field'])) data-tab-mode="{{ $tab['mode_field'] }}" @endif>
                                            <i data-lucide="{{ $tab['icon'] }}" class="i"></i>
                                            <span class="crud-tab-label">{{ $tab['label'] }}</span>
                                            <small class="crud-tab-badge" data-tab-badge>{{ empty($tab['mode_field']) ? 'Utama' : '' }}</small>
                                        </button>
                                    @endforeach
                                </div>
                                @foreach($section['tabs'] as $tab)
                                    <div class="crud-tab-panel" role="tabpanel" id="panel-{{ $tab['id'] }}" aria-labelledby="tab-{{ $tab['id'] }}"
                                         data-tab-panel="{{ $tab['id'] }}" @unless($loop->first) hidden @endunless>
                                        @if(! empty($tab['desc']))<p class="crud-tab-desc">{{ $tab['desc'] }}</p>@endif
                                        <div class="crud-fields">
                                            @foreach($tab['fields'] as $fieldName)
                                                @continue(in_array($fieldName, $nestedFields, true))
                                                @include('admin.crud._field', ['f' => $fieldMap[$fieldName], 'record' => $record])
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="crud-fields">
                                @foreach($section['fields'] as $fieldName)
                                    @if(isset($fieldMap[$fieldName]) && ! in_array($fieldName, $nestedFields, true))
                                        @include('admin.crud._field', ['f' => $fieldMap[$fieldName], 'record' => $record])
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>

        <aside class="crud-form-side">
            <div class="crud-side-card crud-completion-card">
                <div class="crud-ring" style="--pct: {{ $requiredCount ? 0 : 100 }}" data-form-ring>
                    <span data-form-percent>{{ $requiredCount ? 0 : 100 }}%</span>
                </div>
                <div>
                    <h3>Kelengkapan</h3>
                    <p><strong data-form-filled>0</strong> dari <span data-form-total>{{ $requiredCount }}</span> isian wajib sudah terisi.</p>
                    <div class="crud-bar"><span data-form-bar style="width: {{ $requiredCount ? 0 : 100 }}%"></span></div>
                </div>
            </div>

            @if(in_array($seoIndicator, ['service', 'category'], true))
                <div class="crud-side-card crud-seo-card" {{ $seoIndicator === 'service' ? 'data-seo-card' : 'data-category-seo-card' }}>
                    <span class="crud-side-eyebrow"><i data-lucide="search-check" class="i"></i> SEO proforma</span>
                    <h3>Indikator SEO</h3>
                    <p>Perkiraan kesiapan halaman {{ $seoIndicator === 'category' ? 'kategori' : 'ini' }} di hasil pencarian, dari isian form saat ini. Belum tersimpan tidak dihitung Google.</p>
                    <div class="crud-seo-score">
                        <div class="crud-ring" data-seo-ring style="--pct: 0"><span data-seo-percent>0%</span></div>
                        <div>
                            <strong data-seo-label>Belum dinilai</strong>
                            <small data-seo-summary>—</small>
                        </div>
                    </div>
                    <ul class="crud-seo-list" data-seo-list></ul>
                    <div class="crud-seo-snippet">
                        <span class="crud-seo-snippet-eyebrow">Pratinjau hasil Google</span>
                        <p class="crud-seo-snippet-url" data-seo-snippet-url>—</p>
                        <h4 data-seo-snippet-title>—</h4>
                        <p class="crud-seo-snippet-desc" data-seo-snippet-desc>—</p>
                        <p class="crud-seo-counts">
                            <span data-seo-title-count>Judul: 0/60</span>
                            <span data-seo-desc-count>Deskripsi: 0/160</span>
                        </p>
                    </div>
                </div>
            @endif

            @if($seoIndicator === 'banner')
                <div class="crud-side-card crud-seo-card" data-banner-seo-card>
                    <span class="crud-side-eyebrow"><i data-lucide="search-check" class="i"></i> SEO banner</span>
                    <h3>Indikator SEO</h3>
                    <p>Seberapa mudah isi banner dipahami mesin pencari dan pembaca layar, dihitung langsung dari isian form.</p>
                    <div class="crud-seo-score">
                        <div class="crud-ring" data-seo-ring style="--pct: 0"><span data-seo-percent>0%</span></div>
                        <div>
                            <strong data-seo-label>Belum dinilai</strong>
                            <small data-seo-summary>—</small>
                        </div>
                    </div>
                    <ul class="crud-seo-list" data-seo-list></ul>
                </div>
            @endif

            <div class="crud-side-card">
                <h3><i data-lucide="lightbulb" class="i"></i> Tips cepat</h3>
                <ul class="crud-tips">
                    <li>Isian bertanda <span class="crud-required">Wajib</span> harus dilengkapi.</li>
                    <li>Gambar bisa ditarik ke kotak unggah, dipilih dari perangkat, atau ditempel dari clipboard.</li>
                    <li>Klik <strong>Pratinjau hasil</strong> untuk melihat tampilan desktop, tablet, dan mobile.</li>
                    <li>Perubahan baru tersimpan setelah menekan tombol <strong>Simpan</strong>.</li>
                </ul>
            </div>

            @if($record->exists)
                <div class="crud-side-card crud-side-meta">
                    <h3><i data-lucide="history" class="i"></i> Riwayat data</h3>
                    <dl>
                        <div><dt>Dibuat</dt><dd>{{ $record->created_at?->format('d M Y, H:i') ?? '—' }}</dd></div>
                        <div><dt>Diperbarui</dt><dd>{{ $record->updated_at?->format('d M Y, H:i') ?? '—' }}</dd></div>
                    </dl>
                </div>
            @endif
        </aside>
    </form>

    <div class="crud-save-bar" data-save-bar>
        <div class="crud-save-text">
            <i data-lucide="info" class="i"></i>
            <span data-save-hint>Tidak ada perubahan baru.</span>
        </div>
        <div class="crud-save-actions">
            <a class="btn btn-outline-brand" href="{{ route("admin.$route.index") }}">Batal</a>
            <button type="submit" form="crud-form" class="btn btn-brand">
                <i data-lucide="save" class="i"></i> Simpan perubahan
            </button>
        </div>
    </div>
</div>

@include('admin.crud._preview-modal')
@if($rowDetailModal)
    @include('admin.crud._detail-modal')
@endif
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/admin-crud.js') }}"></script>
@endpush
