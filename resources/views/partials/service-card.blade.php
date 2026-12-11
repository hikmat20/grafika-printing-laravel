@php
    $customLink = trim((string) ($s->link ?? ''));
    $detailUrl = $customLink !== '' ? url($customLink) : route('services.show', $s);
    $linkIsExternal = $customLink !== '' && preg_match('#^https?://#i', $customLink);
@endphp
<article class="card-x service-card">
    <div class="card-media">
        <img src="{{ img($s->image) }}" alt="{{ $s->image_alt ?: $s->name }}" width="800" height="600" loading="lazy">
        <span class="tag">{{ $s->category?->name }}</span>
    </div>
    <div class="card-body-x">
        @if($s->category?->name)
            <span class="service-card-category">{{ $s->category->name }}</span>
        @endif
        <h3><a href="{{ $detailUrl }}" @if($linkIsExternal) target="_blank" rel="noopener" @endif>{{ $s->name }}</a></h3>
        <p>{{ $s->short }}</p>
        <div class="service-card-foot">
            <div class="price-from">Mulai dari <strong>{{ rupiah($s->price_from) }}<small class="fw-medium text-muted-x"> / {{ $s->unit }}</small></strong></div>
            <div class="card-actions">
                <a class="btn btn-outline-brand btn-sm" href="{{ $detailUrl }}" @if($linkIsExternal) target="_blank" rel="noopener" @endif aria-label="Lihat detail {{ $s->name }}">Lihat Detail</a>
                @if($customLink !== '')
                    <a class="btn btn-brand btn-sm btn-icon" href="{{ $detailUrl }}" @if($linkIsExternal) target="_blank" rel="noopener" @endif title="Buka tautan pemesanan" aria-label="Buka tautan pemesanan {{ $s->name }}"><i data-lucide="shopping-cart" class="i"></i></a>
                @else
                    <form class="form-inline-add" method="post" action="{{ route('cart.add') }}" data-cart-add>
                        @csrf
                        <input type="hidden" name="slug" value="{{ $s->slug }}">
                        <button type="submit" class="btn btn-brand btn-sm btn-icon" title="Tambah ke keranjang" aria-label="Tambahkan {{ $s->name }} ke keranjang"><i data-lucide="shopping-cart" class="i"></i></button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</article>
