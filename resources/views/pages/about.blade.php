@extends('layouts.app')

@section('content')
@php $ap = setting('tenant.aboutPage', []); $about = setting('tenant.about', []); @endphp
@include('partials.page-head', ['current' => 'Tentang Kami', 'heading' => setting('pageText.about.title', 'Tentang Kami'), 'lead' => setting('pageText.about.lead')])
<section class="section pt-4">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-6">
                <h2>{{ data_get($about, 'title') }}</h2>
                @foreach(data_get($about, 'text', []) as $para)<p class="text-muted-x">{{ $para }}</p>@endforeach
                <ul class="list-unstyled">
                    @foreach(data_get($about, 'highlights', []) as $h)<li class="mb-1"><i data-lucide="badge-check" class="i"></i> {{ $h }}</li>@endforeach
                </ul>
            </div>
            <div class="col-lg-6"><img class="img-fluid rounded-4" src="{{ img(data_get($about, 'image')) }}" alt="{{ data_get($about, 'imageAlt') ?: data_get($about, 'title') }}" width="800" height="600"></div>
        </div>

        @if($stats = setting('tenant.stats'))
            <div class="row g-3 mt-4 text-center">
                @foreach($stats as $st)
                    <div class="col-6 col-lg-3"><div class="card-x p-3"><strong class="h3 d-block mb-0">{{ $st['value'] }}</strong><span class="text-muted-x">{{ $st['label'] }}</span></div></div>
                @endforeach
            </div>
        @endif

        <div class="row g-4 mt-4">
            <div class="col-lg-6">
                <h2 class="h4">{{ data_get($ap, 'vision.title', 'Visi') }}</h2>
                <p class="text-muted-x">{{ data_get($ap, 'vision.text') }}</p>
            </div>
            <div class="col-lg-6">
                <h2 class="h4">{{ data_get($ap, 'missionTitle', 'Misi') }}</h2>
                <ul>@foreach(data_get($ap, 'mission', []) as $m)<li>{{ $m }}</li>@endforeach</ul>
            </div>
        </div>

        @if($ms = data_get($ap, 'milestones'))
            <h2 class="h4 mt-5">{{ setting('pageText.about.milestonesTitle', 'Perjalanan Kami') }}</h2>
            <ol class="list-unstyled mt-3">
                @foreach($ms as $m)<li class="mb-3"><strong>{{ $m['year'] }} — {{ $m['title'] }}</strong><br><span class="text-muted-x">{{ $m['text'] }}</span></li>@endforeach
            </ol>
        @endif
    </div>
</section>
@include('partials.cta-wa')
@endsection
