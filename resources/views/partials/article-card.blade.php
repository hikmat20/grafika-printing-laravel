<article class="card-x article-card">
    <div class="card-media">
        <img src="{{ img($a->image) }}" alt="{{ $a->image_alt ?: $a->title }}" width="800" height="600" loading="lazy">
        @if($a->category)<span class="tag">{{ $a->category }}</span>@endif
    </div>
    <div class="card-body-x">
        <div class="meta-row"><time datetime="{{ $a->published_at?->toDateString() }}">{{ tanggal_id($a->published_at) }}</time><span aria-hidden="true">•</span><span>{{ $a->read_time }} menit baca</span></div>
        <h3><a href="{{ route('blog.show', $a) }}">{{ $a->title }}</a></h3>
        <p>{{ $a->excerpt }}</p>
        <span class="link-arrow mt-auto">Baca selengkapnya <i data-lucide="arrow-right" class="i"></i></span>
    </div>
</article>
