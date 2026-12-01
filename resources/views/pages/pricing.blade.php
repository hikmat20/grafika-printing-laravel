@extends('layouts.app')

@section('content')
@include('partials.page-head', ['current' => 'Harga', 'heading' => 'Daftar Harga', 'lead' => 'Harga jelas per satuan. Harga final dikonfirmasi admin sesuai file dan jumlah pesanan.'])
<section class="section pt-4">
    <div class="container">
        @foreach($categories as $c)
            @if($c->services->isNotEmpty())
                <h2 class="h4 mt-4" id="{{ $c->slug }}">{{ $c->name }}</h2>
                <table class="price-table">
                    <caption class="visually-hidden">Harga {{ $c->name }}</caption>
                    <thead><tr><th scope="col">Layanan</th><th scope="col">Satuan</th><th scope="col">Harga mulai</th><th scope="col">Estimasi</th></tr></thead>
                    <tbody>
                    @foreach($c->services as $s)
                        <tr>
                            <td data-label="Layanan"><a href="{{ route('services.show', $s) }}">{{ $s->name }}</a></td>
                            <td data-label="Satuan">{{ $s->unit }}</td>
                            <td class="price" data-label="Harga mulai">{{ rupiah($s->price_from) }}</td>
                            <td data-label="Estimasi">{{ $s->eta ?: '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        @endforeach
        <p class="form-note mt-3">Harga dapat berubah untuk jumlah besar atau file yang perlu penyesuaian.</p>
    </div>
</section>
@include('partials.cta-wa')
@endsection
