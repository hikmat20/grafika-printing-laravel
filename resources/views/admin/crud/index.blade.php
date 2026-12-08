@extends('admin.layout')
@section('title', $title)

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/admin-crud.css') }}">
@endpush

@section('content')
<div class="crud-page">
    <header class="crud-hero">
        <div class="crud-hero-text">
            <span class="page-eyebrow"><i data-lucide="layout-list" class="i"></i> Kelola konten</span>
            <h1>{{ $title }}</h1>
            <p>{{ $description ?: 'Kelola data '.$singular.' dengan mudah. Gunakan pencarian dan filter untuk menemukan data lebih cepat.' }}</p>
        </div>
        <div class="crud-hero-actions">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-outline-brand">
                <i data-lucide="external-link" class="i"></i><span>Lihat situs</span>
            </a>
            <a class="btn btn-brand" href="{{ route("admin.$route.create") }}">
                <i data-lucide="plus" class="i"></i><span>Tambah {{ $singular }}</span>
            </a>
        </div>
    </header>

    <div class="crud-card">
        <form class="crud-toolbar" method="get" action="{{ route("admin.$route.index") }}" data-crud-filter>
            <div class="crud-search">
                <i data-lucide="search" class="i"></i>
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari {{ mb_strtolower($singular) }}..." data-crud-search autocomplete="off">
            </div>

            @if($hasStatus)
                <label class="crud-select">
                    <span>Status</span>
                    <select name="status" data-auto-submit>
                        <option value="">Semua status</option>
                        <option value="1" @selected($status === '1')>Aktif</option>
                        <option value="0" @selected($status === '0')>Nonaktif</option>
                    </select>
                </label>
            @endif

            @foreach($filters as $key => $filter)
                <label class="crud-select">
                    <span>{{ $filter['label'] }}</span>
                    <select name="filter_{{ $key }}" data-auto-submit>
                        <option value="">Semua {{ mb_strtolower($filter['label']) }}</option>
                        @foreach($filter['options'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) ($activeFilters[$key] ?? '') === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach

            @unless($canReorder)
                <label class="crud-select crud-select-sm">
                    <span>Baris</span>
                    <select name="per_page" data-auto-submit>
                        @foreach([10, 25, 50, 100] as $size)
                            <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </label>
            @endunless

            @if($q !== '' || $status !== '' || $activeFilters)
                <a class="btn btn-ghost" href="{{ route("admin.$route.index") }}">
                    <i data-lucide="rotate-ccw" class="i"></i><span>Reset</span>
                </a>
            @endif
        </form>

        @if($canReorder && $rows->count() > 1)
            <p class="crud-reorder-hint"><i data-lucide="move-vertical" class="i"></i> Seret ikon <strong>⋮⋮</strong> pada baris untuk mengubah urutan tampil.</p>
        @endif
        <div class="crud-table-wrap">
            <table class="crud-table">
                <thead>
                    <tr>
                        <th class="col-no">No.</th>
                        @foreach($columns as $field => $label)
                            <th class="{{ in_array($field, $imageFields, true) ? 'col-image' : '' }}">{{ $label }}</th>
                        @endforeach
                        <th class="col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody @if($canReorder) data-crud-reorder
                       data-reorder-url="{{ route("admin.$route.reorder") }}"
                       data-reorder-token="{{ csrf_token() }}" @endif>
                @forelse($rows as $row)
                    @php $rowNumber = ($rows->currentPage() - 1) * $rows->perPage() + $loop->iteration; @endphp
                    <tr @if($canReorder) data-reorder-row data-reorder-id="{{ $row->getKey() }}" @endif>
                        <td class="col-no">
                            @if($canReorder)<span class="crud-drag-handle" draggable="true" title="Seret untuk mengurutkan" aria-label="Seret untuk mengurutkan">⋮⋮</span>@endif
                            <span class="crud-no" data-row-number>{{ $rowNumber }}</span>
                        </td>
                        @foreach($columns as $field => $label)
                            @php $v = data_get($row, $field); @endphp
                            <td data-label="{{ $label }}">
                                @if(in_array($field, $imageFields, true))
                                    @if($v)
                                        <button type="button" class="crud-thumb js-image-preview"
                                                data-src="{{ img($v) }}"
                                                data-title="{{ data_get($row, 'name') ?: (data_get($row, 'title') ?: $label) }}"
                                                aria-label="Perbesar gambar {{ data_get($row, 'name') ?: (data_get($row, 'title') ?: $singular) }}">
                                            <img src="{{ img($v) }}" alt="{{ data_get($row, 'image_alt') ?: $label }}" loading="lazy">
                                            <span class="crud-thumb-zoom"><i data-lucide="expand" class="i"></i></span>
                                        </button>
                                    @else
                                        <span class="crud-thumb is-empty" title="Belum ada gambar">
                                            <i data-lucide="image-off" class="i"></i>
                                        </span>
                                    @endif
                                @elseif($field === 'name' || $field === 'title')
                                    <div class="crud-primary">
                                        <strong>{{ $v }}</strong>
                                        @if(data_get($row, 'slug'))
                                            <small>/{{ data_get($row, 'slug') }}</small>
                                        @endif
                                        @if(data_get($row, 'category.name'))
                                            <span class="crud-inline">
                                                <i data-lucide="tag" class="i"></i> {{ data_get($row, 'category.name') }}
                                            </span>
                                        @endif
                                    </div>
                                @elseif(is_bool($v))
                                    @if($field === 'is_active')
                                        <span class="badge-s {{ $v ? 'ok' : 'no' }}">{{ $v ? 'Aktif' : 'Nonaktif' }}</span>
                                    @else
                                        <span class="badge-s {{ $v ? 'ok' : 'no' }}">{{ $v ? 'Ya' : 'Tidak' }}</span>
                                    @endif
                                @elseif($v instanceof \DateTimeInterface)
                                    <span class="crud-date">{{ $v->format('d/m/Y') }}</span>
                                    <small class="crud-time">{{ $v->format('H:i') }}</small>
                                @elseif($field === 'price_from')
                                    <strong class="crud-price">{{ rupiah($v) }}</strong>
                                    @if(data_get($row, 'unit'))
                                        <small class="crud-unit">/ {{ data_get($row, 'unit') }}</small>
                                    @endif
                                @elseif($field === 'sort')
                                    <span class="crud-sort">{{ (int) ($v ?? 0) }}</span>
                                @elseif($v === null || $v === '')
                                    <span class="crud-empty-cell">—</span>
                                @else
                                    <span title="{{ $v }}">{{ \Illuminate\Support\Str::limit((string) $v, 48) }}</span>
                                @endif
                            </td>
                        @endforeach
                        <td class="col-actions">
                            <div class="crud-actions">
                                <a class="crud-act crud-act-edit" href="{{ route("admin.$route.edit", $row->getKey()) }}" title="Ubah {{ $singular }}">
                                    <i data-lucide="pencil" class="i"></i><span>Ubah</span>
                                </a>
                                <form class="crud-act-form" method="post" action="{{ route("admin.$route.destroy", $row->getKey()) }}" onsubmit="return confirm('Hapus {{ $singular }} ini? Tindakan ini tidak bisa dibatalkan.')">
                                    @csrf @method('DELETE')
                                    <button class="crud-act crud-act-delete" type="submit" title="Hapus {{ $singular }}">
                                        <i data-lucide="trash-2" class="i"></i><span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) + 2 }}">
                            <div class="crud-empty">
                                <span class="crud-empty-ico"><i data-lucide="search-x" class="i"></i></span>
                                <h3>Belum ada {{ mb_strtolower($singular) }}</h3>
                                <p>{{ $q !== '' || $status !== '' || $activeFilters ? 'Tidak ada data yang cocok dengan pencarian. Coba ubah kata kunci atau filter.' : 'Mulai dengan menambahkan '.mb_strtolower($singular).' pertama Anda.' }}</p>
                                @if($q !== '' || $status !== '' || $activeFilters)
                                    <a class="btn btn-outline-brand" href="{{ route("admin.$route.index") }}"><i data-lucide="rotate-ccw" class="i"></i> Hapus filter</a>
                                @else
                                    <a class="btn btn-brand" href="{{ route("admin.$route.create") }}"><i data-lucide="plus" class="i"></i> Tambah {{ $singular }}</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="crud-meta is-bottom">
            <span>Menampilkan <strong>{{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }}</strong> dari <strong>{{ $rows->total() }}</strong> {{ mb_strtolower($singular) }}</span>
            <div class="crud-chips">
                @if($q !== '')<span class="crud-chip"><i data-lucide="search" class="i"></i> “{{ $q }}”</span>@endif
                @if($status !== '')<span class="crud-chip"><i data-lucide="circle-dot" class="i"></i> {{ $status === '1' ? 'Aktif' : 'Nonaktif' }}</span>@endif
                @foreach($activeFilters as $key => $value)
                    @php
                        $filter = $filters[$key] ?? null;
                        $filterLabel = $filter ? ($filter['options'][$value] ?? $value) : $value;
                    @endphp
                    <span class="crud-chip"><i data-lucide="filter" class="i"></i> {{ $filterLabel }}</span>
                @endforeach
            </div>
        </div>

        @if($rows->hasPages())
            <div class="crud-foot">
                <span>Halaman <strong>{{ $rows->currentPage() }}</strong> dari <strong>{{ $rows->lastPage() }}</strong></span>
                {{ $rows->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>

<div class="crud-modal" id="crud-image-modal" hidden>
    <div class="crud-modal-backdrop" data-close-image></div>
    <div class="crud-image-panel" role="dialog" aria-modal="true" aria-labelledby="crud-image-title">
        <header class="crud-image-bar">
            <div>
                <span class="crud-image-eyebrow"><i data-lucide="image" class="i"></i> Pratinjau gambar</span>
                <h2 id="crud-image-title" data-image-title>Gambar</h2>
            </div>
            <button type="button" class="crud-modal-close" data-close-image aria-label="Tutup pratinjau gambar">
                <i data-lucide="x" class="i"></i>
            </button>
        </header>
        <div class="crud-image-body">
            <img data-image-modal-img src="" alt="">
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/admin-crud.js') }}"></script>
@endpush
