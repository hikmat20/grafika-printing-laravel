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
                                @elseif($field === 'category.name')
                                    @if($v)
                                        <span class="crud-inline"><i data-lucide="tag" class="i"></i> {{ $v }}</span>
                                    @else
                                        <span class="crud-empty-cell">—</span>
                                    @endif
                                @elseif($field === 'name' || $field === 'title')
                                    <div class="crud-primary">
                                        @if($rowDetailModal)
                                            <button type="button" class="crud-name-link js-row-detail"
                                                    data-detail-id="{{ $row->getKey() }}"
                                                    aria-haspopup="dialog"
                                                    title="Lihat detail {{ $v }}">
                                                <strong>{{ $v }}</strong>
                                            </button>
                                        @else
                                            <strong>{{ $v }}</strong>
                                        @endif
                                        @if(data_get($row, 'slug'))
                                            <small>/{{ data_get($row, 'slug') }}</small>
                                        @endif
                                        @if(data_get($row, 'category.name') && ! isset($columns['category.name']))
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

@if($rowDetailModal)
    @php
        $detailData = [];
        $serviceNamesBySlug = $rows->getCollection()->mapWithKeys(fn ($r) => [data_get($r, 'slug') => data_get($r, 'name')])->all();
        foreach ($rows as $detailRow) {
            $detailData[$detailRow->getKey()] = [
                'name' => data_get($detailRow, 'name') ?: data_get($detailRow, 'title'),
                'slug' => data_get($detailRow, 'slug'),
                'category' => data_get($detailRow, 'category.name'),
                'image' => data_get($detailRow, 'image') ? img(data_get($detailRow, 'image')) : null,
                'image_alt' => data_get($detailRow, 'image_alt'),
                'price_from' => (int) (data_get($detailRow, 'price_from') ?? 0),
                'unit' => data_get($detailRow, 'unit'),
                'eta' => data_get($detailRow, 'eta'),
                'weight_gram' => data_get($detailRow, 'weight_gram'),
                'is_active' => (bool) data_get($detailRow, 'is_active'),
                'featured' => (bool) data_get($detailRow, 'featured'),
                'short' => data_get($detailRow, 'short'),
                'description' => data_get($detailRow, 'description'),
                'link' => data_get($detailRow, 'link'),
                'specs' => data_get($detailRow, 'specs') ?: [],
                'pricing' => method_exists($detailRow, 'priceRows') ? $detailRow->priceRows() : (data_get($detailRow, 'pricing') ?: []),
                'option_groups' => method_exists($detailRow, 'optionGroups') ? $detailRow->optionGroups() : [],
                'faqs' => data_get($detailRow, 'faqs') ?: [],
                'related' => collect(data_get($detailRow, 'related') ?: [])->map(fn ($slug) => ['slug' => $slug, 'name' => $serviceNamesBySlug[$slug] ?? $slug])->values()->all(),
                'sort' => data_get($detailRow, 'sort'),
                'created_at' => data_get($detailRow, 'created_at') instanceof \DateTimeInterface ? data_get($detailRow, 'created_at')->format('d/m/Y H:i') : null,
                'updated_at' => data_get($detailRow, 'updated_at') instanceof \DateTimeInterface ? data_get($detailRow, 'updated_at')->format('d/m/Y H:i') : null,
                'edit_url' => route("admin.$route.edit", $detailRow->getKey()),
                'public_url' => data_get($detailRow, 'slug') ? route('services.show', data_get($detailRow, 'slug')) : null,
                'preview_url' => route('admin.services.preview', $detailRow->getKey()),
            ];
        }
    @endphp
    <script type="application/json" id="crud-detail-data">@json($detailData)</script>

    <div class="crud-modal" id="crud-detail-modal" hidden>
        <div class="crud-modal-backdrop" data-close-detail></div>
        <div class="crud-detail-panel" role="dialog" aria-modal="true" aria-labelledby="crud-detail-title">
            <header class="crud-detail-bar">
                <div class="crud-detail-heading">
                    <span class="crud-preview-eyebrow"><i data-lucide="eye" class="i"></i> Detail {{ $singular }}</span>
                    <h2 id="crud-detail-title" data-detail-title>Detail</h2>
                    <p class="crud-detail-slug" data-detail-slug></p>
                    <div class="crud-detail-badges">
                        <span class="badge-s ok" data-detail-status>Aktif</span>
                        <span class="crud-inline" data-detail-category hidden><i data-lucide="tag" class="i"></i><span data-detail-category-text></span></span>
                        <span class="crud-inline" data-detail-featured hidden><i data-lucide="star" class="i"></i> Terlaris</span>
                    </div>
                </div>
                <button type="button" class="crud-modal-close" data-close-detail aria-label="Tutup detail">
                    <i data-lucide="x" class="i"></i>
                </button>
            </header>

            <div class="crud-detail-body">
                <div class="crud-detail-media">
                    <img data-detail-img src="" alt="">
                    <span class="crud-detail-media-empty" data-detail-img-empty hidden><i data-lucide="image-off" class="i"></i> Belum ada gambar</span>
                </div>

                <div class="crud-detail-main">
                    <section class="crud-detail-section" data-detail-section="ringkasan">
                        <p class="crud-detail-short" data-detail-short></p>
                        <p class="crud-detail-desc" data-detail-description></p>
                    </section>

                    <section class="crud-detail-section">
                        <h3><i data-lucide="info" class="i"></i> Informasi</h3>
                        <dl class="crud-detail-meta">
                            <div><dt>Kategori</dt><dd data-detail-field="category">—</dd></div>
                            <div><dt>Slug</dt><dd data-detail-field="slug">—</dd></div>
                            <div><dt>Harga mulai dari</dt><dd data-detail-field="price">—</dd></div>
                            <div><dt>Estimasi selesai</dt><dd data-detail-field="eta">—</dd></div>
                            <div><dt>Berat per satuan</dt><dd data-detail-field="weight">—</dd></div>
                            <div><dt>Urutan tampil</dt><dd data-detail-field="sort">—</dd></div>
                            <div><dt>Tautan pemesanan</dt><dd data-detail-field="link">—</dd></div>
                            <div><dt>Dibuat</dt><dd data-detail-field="created_at">—</dd></div>
                            <div><dt>Terakhir diubah</dt><dd data-detail-field="updated_at">—</dd></div>
                        </dl>
                    </section>

                    <section class="crud-detail-section" data-detail-section="specs" hidden>
                        <h3><i data-lucide="list-checks" class="i"></i> Spesifikasi</h3>
                        <div class="crud-table-wrap"><table class="crud-detail-table"><tbody data-detail-specs></tbody></table></div>
                    </section>

                    <section class="crud-detail-section" data-detail-section="options" hidden>
                        <h3><i data-lucide="layers" class="i"></i> Pilihan pesanan</h3>
                        <div class="crud-detail-groups" data-detail-options></div>
                    </section>

                    <section class="crud-detail-section" data-detail-section="pricing" hidden>
                        <h3><i data-lucide="badge-dollar-sign" class="i"></i> Daftar harga</h3>
                        <div class="crud-table-wrap">
                            <table class="crud-detail-table">
                                <thead><tr><th>Spesifikasi</th><th>Satuan</th><th>Harga</th><th>Catatan</th></tr></thead>
                                <tbody data-detail-pricing></tbody>
                            </table>
                        </div>
                    </section>

                    <section class="crud-detail-section" data-detail-section="faqs" hidden>
                        <h3><i data-lucide="message-circle-question" class="i"></i> Pertanyaan umum</h3>
                        <div class="crud-detail-faqs" data-detail-faqs></div>
                    </section>

                    <section class="crud-detail-section" data-detail-section="related" hidden>
                        <h3><i data-lucide="link" class="i"></i> Layanan terkait</h3>
                        <div class="crud-detail-chips" data-detail-related></div>
                    </section>

                    <p class="crud-detail-note" data-detail-public-note hidden>Layanan ini nonaktif, jadi halaman publiknya tidak tersedia untuk pengunjung. Tautan di bawah membuka pratinjau khusus admin.</p>
                </div>
            </div>

            <footer class="crud-detail-foot">
                <a class="btn btn-outline-brand" data-detail-public href="#" target="_blank" rel="noopener"><i data-lucide="external-link" class="i"></i><span data-detail-public-label>Lihat halaman publik</span></a>
                <span class="crud-detail-foot-spacer"></span>
                <button type="button" class="btn btn-ghost" data-close-detail>Tutup</button>
                <a class="btn btn-brand" data-detail-edit href="#"><i data-lucide="pencil" class="i"></i><span>Ubah {{ $singular }}</span></a>
            </footer>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script src="{{ asset('assets/js/admin-crud.js') }}"></script>
@endpush
