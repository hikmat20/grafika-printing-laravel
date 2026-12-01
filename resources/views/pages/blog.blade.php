@extends('layouts.app')

@section('content')
@include('partials.page-head', ['current' => 'Artikel', 'heading' => 'Artikel & Tips Cetak', 'lead' => 'Panduan singkat memilih kertas, ukuran banner, jenis jilid, dan menyiapkan file.'])
<section class="section pt-4">
    <div class="container">
        <div class="row g-3 g-lg-4">
            @foreach($articles as $a)
                <div class="col-12 col-md-6 col-lg-4">@include('partials.article-card', ['a' => $a])</div>
            @endforeach
        </div>
        {{ $articles->links() }}
    </div>
</section>
@endsection
