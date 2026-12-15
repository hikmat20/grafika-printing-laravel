@extends('layouts.app')

@section('content')
@php
    $pt = setting('pageText.service', []);
    $prices = [];
    foreach ($service->optionGroups() as $o) {
        foreach (($o['prices'] ?? []) as $choice => $delta) { $prices[($o['label'] ?? '').'||'.$choice] = $delta; }
    }
    $variantPrices = $service->variantPriceMap();

    $serviceUrl = route('services.show', $service);
    $cityName = setting('tenant.city', '');
    $graph = [
        [
            '@type' => 'Service',
            '@id' => $serviceUrl.'#service',
            'name' => $service->name,
            'description' => $service->seoDescription(),
            'image' => $service->image ? img($service->image) : null,
            'url' => $serviceUrl,
            'serviceType' => $service->category?->name,
            'provider' => ['@type' => 'Organization', 'name' => setting('tenant.name', config('app.name'))],
            'areaServed' => $cityName ?: null,
            'offers' => [
                '@type' => 'Offer',
                'url' => $serviceUrl,
                'price' => (int) $service->price_from,
                'priceCurrency' => 'IDR',
                'availability' => 'https://schema.org/InStock',
            ],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Layanan', 'item' => route('services.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $service->name, 'item' => $serviceUrl],
            ],
        ],
    ];
    if (! empty($service->faqs)) {
        $graph[] = [
            '@type' => 'FAQPage',
            'mainEntity' => collect($service->faqs)->map(fn ($faq) => [
                '@type' => 'Question',
                'name' => $faq['q'] ?? '',
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a'] ?? ''],
            ])->values()->all(),
        ];
    }
    $structuredData = ['@context' => 'https://schema.org', '@graph' => $graph];
@endphp

@push('head')
<script type="application/ld+json">@json($structuredData)</script>
@endpush
@include('partials.page-head', ['crumbs' => ['Layanan' => route('services.index')], 'current' => $service->name, 'heading' => $service->name, 'lead' => $service->short])
<section class="section pt-4">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-8">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a class="tag-pill" href="{{ route('services.index', ['kategori' => $service->category?->slug]) }}">{{ $service->category?->name }}</a>
                </div>
                <figure class="detail-media"><img src="{{ img($service->image) }}" alt="{{ $service->image_alt ?: $service->name }}" width="800" height="600"></figure>
                <h2 class="h4">Tentang layanan ini</h2>
                @php
                    $descriptionParagraphs = collect(preg_split('/\R\s*\R/', trim((string) ($service->description ?? ''))))
                        ->filter(fn ($paragraph) => trim($paragraph) !== '')
                        ->values();
                @endphp
                <div class="service-description">
                    @foreach($descriptionParagraphs as $descriptionParagraph)
                        <p class="text-muted-x">{!! nl2br(e($descriptionParagraph)) !!}</p>
                    @endforeach
                </div>

                @if(!empty($service->specs))
                    <h2 class="h4 mt-4">Spesifikasi</h2>
                    <dl class="spec-list">
                        @foreach($service->specs as $sp)
                            <div><dt>{{ $sp['label'] }}</dt><dd>{{ $sp['value'] }}</dd></div>
                        @endforeach
                    </dl>
                @endif

                @if(!empty($service->priceRows()))
                    <h2 class="h4 mt-5" id="pricing-title">{{ data_get($pt, 'pricingTitle', 'Daftar harga') }}</h2>
                    <table class="price-table">
                        <caption class="visually-hidden">Daftar harga {{ $service->name }}</caption>
                        <thead><tr><th scope="col">Spesifikasi</th><th scope="col">Satuan</th><th scope="col">Harga</th><th scope="col">Catatan</th></tr></thead>
                        <tbody>
                        @foreach($service->priceRows() as $r)
                            <tr>
                                <td data-label="Spesifikasi">{{ $r['spec'] }}</td>
                                <td data-label="Satuan">{{ $r['unit'] ?? $service->unit }}</td>
                                <td class="price" data-label="Harga">{{ rupiah($r['price']) }}</td>
                                <td data-label="Catatan">{{ $r['note'] ?: '-' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    <p class="form-note mt-2">{{ data_get($pt, 'pricingNote') }}</p>
                @endif

                @if(!empty($service->faqs))
                    <h2 class="h4 mt-5">{{ data_get($pt, 'faqTitle', 'Pertanyaan tentang layanan ini') }}</h2>
                    <div class="faq-list mt-3">
                        @foreach($service->faqs as $i => $f)
                            <div class="faq-item">
                                <h3 class="m-0"><button type="button" class="faq-q" aria-expanded="false" aria-controls="faq-{{ $i }}-a" id="faq-{{ $i }}-q"><span>{{ $f['q'] }}</span><i data-lucide="chevron-down" class="i"></i></button></h3>
                                <div class="faq-a" id="faq-{{ $i }}-a" role="region" aria-labelledby="faq-{{ $i }}-q"><div><p>{{ $f['a'] }}</p></div></div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="col-lg-4">
                <button class="mobile-order-backdrop" type="button" data-close-order aria-label="Tutup pilihan pesanan"></button>
                <aside class="order-card order-card--config" aria-labelledby="order-title" data-order-panel>
                    <div class="mobile-order-panel-head">
                        <span class="mobile-order-handle" aria-hidden="true"></span>
                        <button class="mobile-order-close" type="button" data-close-order aria-label="Tutup pilihan pesanan">&times;</button>
                    </div>
                    <h2 id="order-title" class="h5">{{ data_get($pt, 'orderTitle', 'Pesan layanan ini') }}</h2>
                    @if($service->eta)<p class="eta"><i data-lucide="timer" class="i"></i><span>{{ $service->eta }}</span></p>@endif
                    <form method="post" action="{{ route('cart.add') }}" data-config data-cart-add data-base="{{ $service->price_from }}" data-prices='@json($prices)' data-variant-prices="{{ json_encode($variantPrices, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}">
                        @csrf
                        <input type="hidden" name="slug" value="{{ $service->slug }}">
                        <ol class="cfg-steps">
                            @if(!empty($service->optionGroups()))
                            <li class="cfg-step">
                                <h3>Pilih spesifikasi</h3>
                                @foreach($service->optionGroups() as $oi => $o)
                                    <fieldset class="cfg-group">
                                        <legend>{{ $o['label'] }}</legend>
                                        <div class="cfg-choices">
                                            @foreach($o['choices'] as $ci => $choice)
                                                <label class="cfg-choice">
                                                    <input type="radio" name="options[{{ $o['label'] }}]" value="{{ $choice }}" data-opt="{{ $o['label'] }}" @checked($ci === 0)>
                                                    <span class="cfg-choice-in">{{ $choice }}@if(!empty($o['prices'][$choice]))<small>+{{ rupiah($o['prices'][$choice]) }}</small>@endif</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endforeach
                            </li>
                            @endif
                            <li class="cfg-step">
                                <h3>Jumlah ({{ $service->unit }})</h3>
                                <div class="cfg-qty-control">
                                    <button type="button" data-qty-step="-1" aria-label="Kurangi jumlah"><i data-lucide="minus" class="i"></i></button>
                                    <input class="form-control" type="number" name="qty" min="1" max="{{ \App\Support\Cart::MAX_QTY }}" value="1" data-cfg-qty aria-label="Jumlah">
                                    <button type="button" data-qty-step="1" aria-label="Tambah jumlah"><i data-lucide="plus" class="i"></i></button>
                                </div>
                            </li>
                        </ol>
                        <dl class="cfg-sum">
                            <div><dt>Harga satuan</dt><dd data-cfg-unit>{{ rupiah($service->price_from) }}</dd></div>
                            <div class="cfg-total"><dt>Estimasi total</dt><dd data-cfg-total role="status" aria-live="polite">{{ rupiah($service->price_from) }}</dd></div>
                        </dl>
                        <p class="form-note">Estimasi untuk pilihan di atas; harga final dikonfirmasi admin setelah file desain diperiksa.</p>
                        <button type="submit" class="btn btn-brand btn-lg w-100" data-submit-cart><i data-lucide="shopping-cart" class="i"></i> {{ data_get($pt, 'orderButton', 'Tambah ke Keranjang') }}</button>
                        <button type="submit" name="go" value="1" class="btn btn-outline-brand btn-lg w-100 mt-2" data-submit-buy>Beli Sekarang</button>
                    </form>
                </aside>
            </div>
        </div>
        <div class="mobile-order-dock" data-order-dock>
            <div class="mobile-order-dock-actions">
                <a class="mobile-order-chat" href="{{ wa_url('Halo '.setting('tenant.name').', saya ingin bertanya tentang layanan '.$service->name.'.') }}" target="_blank" rel="noopener noreferrer" aria-label="Chat tentang layanan ini di WhatsApp">
                    <i data-lucide="message-circle" class="i"></i><span>Chat</span>
                </a>
                <button class="mobile-order-add" type="button" data-open-order data-order-intent="cart">
                    <i data-lucide="shopping-cart" class="i"></i><span>Masuk keranjang</span>
                </button>
                <button class="mobile-order-buy" type="button" data-open-order data-order-intent="buy">
                    <i data-lucide="zap" class="i"></i><span>Beli sekarang</span><span class="mobile-buy-price" data-mobile-buy-price>{{ rupiah($service->price_from) }}</span>
                </button>
            </div>
        </div>
    </div>
</section>

@if($related->isNotEmpty())
<section class="section section-alt" aria-labelledby="related-title">
    <div class="container">
        <h2 id="related-title" class="h3 mb-4">{{ data_get($pt, 'relatedTitle', 'Layanan terkait') }}</h2>
        <div class="related-services-track" role="list" aria-label="{{ data_get($pt, 'relatedTitle', 'Layanan terkait') }}">
            @foreach($related as $s)
                <div class="related-service-card" role="listitem">@include('partials.service-card', ['s' => $s])</div>
            @endforeach
        </div>
    </div>
</section>
@endif
@include('partials.cta-wa')
@endsection
