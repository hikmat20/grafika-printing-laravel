@extends('layouts.app')

@section('content')
@include('partials.page-head', ['crumbs' => ['Artikel' => route('blog.index')], 'current' => $article->title, 'heading' => $article->title, 'lead' => $article->excerpt])
<section class="section pt-4">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-8">
                <div class="meta-row mb-3"><time datetime="{{ $article->published_at?->toDateString() }}">{{ tanggal_id($article->published_at) }}</time>
                    @if($article->author)<span aria-hidden="true">•</span><span>{{ $article->author }}</span>@endif<span aria-hidden="true">•</span><span>{{ $article->read_time }} menit baca</span></div>
                <figure class="detail-media"><img src="{{ img($article->image) }}" alt="{{ $article->image_alt ?: $article->title }}" width="800" height="600"></figure>
                <div class="prose-article">
                    @foreach($article->body ?? [] as $b)
                        @switch($b['type'] ?? 'p')
                            @case('h2') <h2>{{ $b['text'] }}</h2> @break
                            @case('ul') <ul>@foreach($b['items'] ?? [] as $it)<li>{{ $it }}</li>@endforeach</ul> @break
                            @case('note') <div class="note">{{ $b['text'] }}</div> @break
                            @default <p>{{ $b['text'] ?? '' }}</p>
                        @endswitch
                    @endforeach
                </div>
            </div>
            <div class="col-lg-4">
                @if($services->isNotEmpty())
                    <aside class="summary-card mb-4">
                        <h2 class="h5">Layanan terkait</h2>
                        <ul class="list-unstyled mb-0">@foreach($services as $s)<li class="mb-2"><a href="{{ route('services.show', $s) }}">{{ $s->name }}</a> <span class="text-muted-x">— mulai {{ rupiah($s->price_from) }}</span></li>@endforeach</ul>
                    </aside>
                @endif
                <a class="btn btn-wa w-100" href="{{ wa_url('Halo, saya baca artikel "'.$article->title.'" dan ingin bertanya.') }}" target="_blank" rel="noopener noreferrer">Tanya lewat WhatsApp</a>
            </div>
        </div>
    </div>
</section>
@if($others->isNotEmpty())
<section class="section section-alt"><div class="container">
    <h2 class="h3 mb-4">Artikel lainnya</h2>
    <div class="row g-3 g-lg-4">@foreach($others as $a)<div class="col-12 col-md-6 col-lg-4">@include('partials.article-card', ['a' => $a])</div>@endforeach</div>
</div></section>
@endif
@endsection
