@extends('layouts.app')

@section('content')
@php $pt = setting('pageText.portfolio', []); @endphp
@include('partials.page-head', ['current' => 'Portofolio', 'heading' => data_get($pt, 'title', 'Portofolio'), 'lead' => data_get($pt, 'lead')])
<section class="section pt-4">
    <div class="container">
        <div class="row g-3 g-lg-4">
            @foreach($items as $p)
                <div class="col-12 col-sm-6 col-lg-3">
                    <article class="card-x">
                        <div class="card-media"><img src="{{ img($p->image) }}" alt="{{ $p->image_alt ?: $p->title }}" width="800" height="600" loading="lazy">@if($p->category)<span class="tag">{{ $p->category }}</span>@endif</div>
                        <div class="card-body-x">
                            <h3>{{ $p->title }}</h3>
                            <p>{{ $p->description }}</p>
                            @if($p->client)<p class="form-note mb-0">Klien: {{ $p->client }}</p>@endif
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
@include('partials.cta-wa')
@endsection
