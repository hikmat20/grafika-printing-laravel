@extends('layouts.app')

@section('content')
@php $pt = setting('pageText.services', []); @endphp
@include('partials.page-head', ['current' => 'Layanan', 'heading' => data_get($pt, 'title', 'Layanan Kami'), 'lead' => data_get($pt, 'lead')])
<section class="section pt-4">
    <div class="container">
        <form class="search-bar-page" method="get" action="{{ route('services.index') }}" role="search">
            @if($kategori)<input type="hidden" name="kategori" value="{{ $kategori }}">@endif
            <label class="visually-hidden" for="q">{{ data_get($pt, 'searchLabel', 'Cari layanan') }}</label>
            <input id="q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="{{ data_get($pt, 'searchPlaceholder') }}" maxlength="80">
            <button class="btn btn-brand" type="submit">Cari</button>
        </form>
        <div class="chip-row" aria-label="{{ data_get($pt, 'categoryLabel', 'Kategori') }}">
            <a href="{{ route('services.index', array_filter(['q' => $q])) }}" class="{{ $kategori === '' ? 'is-active' : '' }}">Semua</a>
            @foreach($categories as $c)
                <a href="{{ route('services.index', array_filter(['q' => $q, 'kategori' => $c->slug])) }}" class="{{ $kategori === $c->slug ? 'is-active' : '' }}">{{ $c->name }}</a>
            @endforeach
        </div>

        @if($services->isEmpty())
            <div class="text-center py-5">
                <h2 class="h4">{{ data_get($pt, 'empty.title') }}</h2>
                <p class="text-muted-x">{{ data_get($pt, 'empty.text') }}</p>
                <a class="btn btn-wa" href="{{ wa_url('Halo, saya mencari layanan: '.$q) }}" target="_blank" rel="noopener">{{ data_get($pt, 'empty.button') }}</a>
            </div>
        @else
            <div class="row g-3 g-lg-4 service-grid">
                @foreach($services as $s)
                    <div class="col-6 col-lg-3">@include('partials.service-card', ['s' => $s])</div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@include('partials.cta-wa')
@endsection
