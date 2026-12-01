@extends('layouts.app')

@section('content')
@include('partials.page-head', ['current' => 'FAQ', 'heading' => 'Pertanyaan yang Sering Diajukan', 'lead' => 'Jawaban untuk pertanyaan umum seputar pemesanan, pembayaran, dan pengerjaan.'])
<section class="section pt-4">
    <div class="container" style="max-width: 860px">
        @foreach($groups as $g)
            @if($g->faqs->isNotEmpty())
                <h2 class="h4 mt-4" id="{{ $g->slug }}"><i data-lucide="{{ $g->icon }}" class="i"></i> {{ $g->name }}</h2>
                <div class="faq-list mt-3">
                    @foreach($g->faqs as $f)
                        <div class="faq-item">
                            <h3 class="m-0"><button type="button" class="faq-q" aria-expanded="false" aria-controls="f{{ $f->id }}-a" id="f{{ $f->id }}-q"><span>{{ $f->question }}</span><i data-lucide="chevron-down" class="i"></i></button></h3>
                            <div class="faq-a" id="f{{ $f->id }}-a" role="region" aria-labelledby="f{{ $f->id }}-q"><div><p>{{ $f->answer }}</p></div></div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endforeach
    </div>
</section>
@include('partials.cta-wa')
@endsection
