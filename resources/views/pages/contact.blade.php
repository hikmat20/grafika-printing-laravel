@extends('layouts.app')

@section('content')
@include('partials.page-head', ['current' => 'Kontak', 'heading' => setting('pageText.contact.title', 'Kontak & Lokasi'), 'lead' => setting('pageText.contact.lead')])
<section class="section pt-4">
    <div class="container">
        @if(session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
        <div class="row g-4 g-lg-5">
            <div class="col-lg-5">
                <ul class="list-unstyled">
                    <li class="mb-3"><i data-lucide="map-pin" class="i"></i> {{ setting('tenant.address') }}</li>
                    <li class="mb-3"><i data-lucide="phone" class="i"></i> <a href="tel:+{{ setting('tenant.phone') }}">{{ setting('tenant.phoneDisplay') }}</a></li>
                    <li class="mb-3"><i data-lucide="mail" class="i"></i> <a href="mailto:{{ setting('tenant.email') }}">{{ setting('tenant.email') }}</a></li>
                </ul>
                <h2 class="h5">Jam buka</h2>
                <ul class="list-unstyled">@foreach(setting('tenant.hours', []) as $h)<li>{{ $h['day'] }}: {{ $h['time'] }}</li>@endforeach</ul>
                <a class="btn btn-wa" href="{{ wa_url('Halo '.setting('tenant.name').', saya ingin bertanya.') }}" target="_blank" rel="noopener noreferrer"><i data-lucide="message-circle" class="i"></i> Chat WhatsApp</a>
            </div>
            <div class="col-lg-7">
                <form method="post" action="{{ route('contact.send') }}" class="summary-card" novalidate>
                    @csrf
                    <h2 class="h5 mb-3">Kirim pesan</h2>
                    <div class="mb-3"><label class="form-label" for="name">Nama</label><input class="form-control" id="name" name="name" value="{{ old('name') }}" required>@error('name')<div class="field-error">{{ $message }}</div>@enderror</div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><label class="form-label" for="phone">WhatsApp / telepon</label><input class="form-control" id="phone" name="phone" value="{{ old('phone') }}">@error('phone')<div class="field-error">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}">@error('email')<div class="field-error">{{ $message }}</div>@enderror</div>
                    </div>
                    <div class="mb-3"><label class="form-label" for="subject">Subjek</label><input class="form-control" id="subject" name="subject" value="{{ old('subject') }}"></div>
                    <div class="mb-3"><label class="form-label" for="message">Pesan</label><textarea class="form-control" id="message" name="message" rows="5" required>{{ old('message') }}</textarea>@error('message')<div class="field-error">{{ $message }}</div>@enderror</div>
                    <button class="btn btn-brand btn-lg" type="submit">Kirim Pesan</button>
                </form>
            </div>
        </div>
        @if($map = setting('tenant.mapEmbed'))
            <div class="ratio ratio-21x9 mt-5"><iframe src="{{ $map }}" title="Peta lokasi" loading="lazy" referrerpolicy="no-referrer-when-downgrade" style="border:0;border-radius:16px"></iframe></div>
        @endif
    </div>
</section>
@endsection
