<article class="card-x service-card">
    <div class="card-media">
        <img src="{{ img($s->image) }}" alt="{{ $s->image_alt }}" width="800" height="600" loading="lazy">
        <span class="tag">{{ $s->category?->name }}</span>
    </div>
    <div class="card-body-x">
        @if($s->category?->name)
            <span class="service-card-category">{{ $s->category->name }}</span>
        @endif
        <h3><a href="{{ route('services.show', $s) }}">{{ $s->name }}</a></h3>
        <p>{{ $s->short }}</p>
        <div class="service-card-foot">
            <div class="price-from">Mulai dari <strong>{{ rupiah($s->price_from) }}<small class="fw-medium text-muted-x"> / {{ $s->unit }}</small></strong></div>
            <div class="card-actions">
                <a class="btn btn-outline-brand btn-sm" href="{{ route('services.show', $s) }}" aria-label="Lihat detail {{ $s->name }}">Lihat Detail</a>
                <form class="form-inline-add" method="post" action="{{ route('cart.add') }}" data-cart-add>
                    @csrf
                    <input type="hidden" name="slug" value="{{ $s->slug }}">
                    <button type="submit" class="btn btn-brand btn-sm btn-icon" title="Tambah ke keranjang" aria-label="Tambahkan {{ $s->name }} ke keranjang"><i data-lucide="shopping-cart" class="i"></i></button>
                </form>
            </div>
        </div>
    </div>
</article>
