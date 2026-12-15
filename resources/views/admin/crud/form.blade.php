@extends('admin.layout')
@section('title', ($record->exists ? 'Ubah ' : 'Tambah ').$singular)

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/admin-crud.css') }}">
@endpush

@section('content')
@php
    $action = $record->exists ? route("admin.$route.update", $record->getKey()) : route("admin.$route.store");
    $requiredCount = collect($fields)->filter(fn ($field) => in_array('required', (array) ($field['rules'] ?? []), true))->count();
    $previewTitle = $record->exists ? 'Ubah '.$singular : 'Tambah '.$singular;
@endphp

<div class="crud-page crud-form-page"
     data-preview-kind="{{ $previewKind }}"
     data-preview-title="{{ $previewTitle }}"
     data-preview-url="{{ $previewUrl }}"
     data-record-id="{{ $record->getKey() }}"
     data-brand="{{ setting('tenant.name', config('app.name')) }}"
     data-seo-city="{{ setting('tenant.city', '') }}"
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
                        <div class="crud-fields">
                            @foreach($section['fields'] as $fieldName)
                                @if(isset($fieldMap[$fieldName]))
                                    @include('admin.crud._field', ['f' => $fieldMap[$fieldName], 'record' => $record])
                                @endif
                            @endforeach
                        </div>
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

            @if($rowDetailModal)
                <div class="crud-side-card crud-seo-card" data-seo-card>
                    <span class="crud-side-eyebrow"><i data-lucide="search-check" class="i"></i> SEO proforma</span>
                    <h3>Indikator SEO</h3>
                    <p>Perkiraan kesiapan halaman ini di hasil pencarian, dari isian form saat ini. Belum tersimpan tidak dihitung Google.</p>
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

            <div class="crud-side-card">
                <h3><i data-lucide="lightbulb" class="i"></i> Tips cepat</h3>
                <ul class="crud-tips">
                    <li>Isian bertanda <span class="crud-required">Wajib</span> harus dilengkapi.</li>
                    <li>Gambar bisa ditarik ke kotak unggah, dipilih dari perangkat, atau ditempel dari clipboard.</li>
                    <li>Klik <strong>Pratinjau hasil</strong> untuk melihat tampilan desktop, tablet, dan mobile.</li>
                    <li>Perubahan baru tersimpan setelah menekan tombol <strong>Simpan</strong>.</li>
                </ul>
            </div>

            <div class="crud-side-card crud-side-preview">
                <span class="crud-side-eyebrow"><i data-lucide="monitor-smartphone" class="i"></i> Pratinjau</span>
                <h3>Lihat hasil sebelum simpan</h3>
                <p>Cek tampilan {{ mb_strtolower($singular) }} di tiga ukuran layar, tanpa meninggalkan halaman ini.</p>
                <button type="button" class="btn btn-outline-brand w-100" data-open-preview>
                    <i data-lucide="eye" class="i"></i> Buka pratinjau
                </button>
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
<script src="{{ asset('assets/js/admin-crud.js') }}"></script>
@endpush
