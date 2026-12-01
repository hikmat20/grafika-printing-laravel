<div class="breadcrumb-wrap">
    <div class="container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                @foreach($crumbs ?? [] as $label => $url)
                    <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                @endforeach
                <li class="breadcrumb-item active" aria-current="page">{{ $current }}</li>
            </ol>
        </nav>
    </div>
</div>
<section class="page-head" aria-labelledby="page-title">
    <div class="container">
        <h1 id="page-title">{{ $heading }}</h1>
        @isset($lead)<p class="page-lead">{{ $lead }}</p>@endisset
    </div>
</section>
