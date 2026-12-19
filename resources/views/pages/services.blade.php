@extends('layouts.app')

@section('content')
@php $pt = setting('pageText.services', []); @endphp
@if($activeCategory)
    @include('partials.page-head', ['crumbs' => ['Layanan' => route('services.index')], 'current' => $activeCategory->name,
        'heading' => $activeCategory->name, 'lead' => $activeCategory->description ?: data_get($pt, 'lead')])
@else
    @include('partials.page-head', ['current' => 'Layanan', 'heading' => data_get($pt, 'title', 'Layanan Kami'), 'lead' => data_get($pt, 'lead')])
@endif
<section class="section pt-4">
    <div class="container">
        <div class="chip-row" aria-label="{{ data_get($pt, 'categoryLabel', 'Kategori') }}">
            <a href="{{ route('services.index', array_filter(['q' => $q, 'sort' => $sort !== 'populer' ? $sort : null])) }}" class="{{ $kategori === '' ? 'is-active' : '' }}">Semua <span class="chip-count">{{ $totalServices }}</span></a>
            @foreach($categories as $c)
                <a href="{{ route('services.index', array_filter(['q' => $q, 'sort' => $sort !== 'populer' ? $sort : null, 'kategori' => $c->slug])) }}" class="{{ $kategori === $c->slug ? 'is-active' : '' }}">{{ $c->name }} <span class="chip-count">{{ $c->services_count }}</span></a>
            @endforeach
        </div>

        <div class="sort-bar">
            <form class="sort-form" method="get" action="{{ route('services.index') }}">
                @if($q)<input type="hidden" name="q" value="{{ $q }}">@endif
                @if($kategori)<input type="hidden" name="kategori" value="{{ $kategori }}">@endif
                <label for="sort">Urutkan</label>
                <select id="sort" name="sort" class="form-select" data-auto-submit>
                    @foreach($sortOptions as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-brand btn-sm" type="submit">Terapkan</button></noscript>
            </form>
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
