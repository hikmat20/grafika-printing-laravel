@extends('admin.layout')
@section('title', 'Pengaturan')
@section('content')
<h1>Pengaturan Situs</h1>
<form class="admin-card" method="post" action="{{ route('admin.settings.update') }}">
    @csrf @method('PUT')
    @foreach($fields as $path => $label)
        @php $id = str_replace('.', '_', $path); @endphp
        <div class="mb-3">
            <label class="form-label" for="{{ $id }}">{{ $label }}</label>
            @if(in_array($path, ['address', 'hero.subheadline', 'cta.text']))
                <textarea class="form-control" id="{{ $id }}" name="{{ $id }}" rows="3">{{ old($id, $values[$path]) }}</textarea>
            @else
                <input class="form-control" id="{{ $id }}" name="{{ $id }}" value="{{ old($id, $values[$path]) }}">
            @endif
        </div>
    @endforeach
    <hr class="my-4">
    <h2 class="h5">Notifikasi pesanan & pesan kontak</h2>
    <p class="help">Status saluran (token dipasang di file <code>.env</code> server, bukan di sini):
        @foreach($channels as $name => $on)<span class="badge-s {{ $on ? 'ok' : 'no' }}">{{ $name }}: {{ $on ? 'aktif' : 'belum diatur' }}</span> @endforeach</p>
    <div class="mb-3"><label class="form-label" for="notify_email">Email penerima notifikasi</label><input class="form-control" type="email" id="notify_email" name="notify_email" value="{{ old('notify_email', $notify['email']) }}"></div>
    <div class="mb-3"><label class="form-label" for="notify_whatsapp">Nomor WhatsApp admin penerima notifikasi (08xx atau 628xx)</label><input class="form-control" id="notify_whatsapp" name="notify_whatsapp" value="{{ old('notify_whatsapp', $notify['whatsapp']) }}"></div>
    <input type="hidden" name="notify_customer_status" value="0">
    <div class="form-check mb-4"><input class="form-check-input" type="checkbox" id="notify_customer_status" name="notify_customer_status" value="1" @checked(old('notify_customer_status', $notify['customer_status']))><label class="form-check-label" for="notify_customer_status">Kirim WhatsApp ke pelanggan saat status pesanan berubah</label></div>
    <button class="btn btn-brand" type="submit">Simpan pengaturan</button>
</form>
@endsection
