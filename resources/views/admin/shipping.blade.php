@extends('admin.layout')
@section('title', 'Ongkir')
@section('content')
<h1>Pengaturan Ongkir</h1>
<p class="help">Ongkir dihitung dari tabel tarif: <code>(base + perKg × kg ditagih) × faktor zona</code>, dibulatkan ke atas per Rp 500. Zona wilayah diatur di menu <a href="{{ route('admin.regions.index') }}">Wilayah Kirim</a>, berat tiap layanan di form Layanan.</p>
<form class="admin-card" method="post" action="{{ route('admin.shipping.update') }}">
    @csrf @method('PUT')
    <div class="row g-3 mb-3">
        <div class="col-md-8"><label class="form-label" for="originLabel">Asal pengiriman</label><input class="form-control" id="originLabel" name="originLabel" value="{{ old('originLabel', $s['originLabel'] ?? '') }}"></div>
        <div class="col-md-4"><label class="form-label" for="defaultWeightGram">Berat bawaan per satuan (gram)</label><input class="form-control" type="number" min="1" id="defaultWeightGram" name="defaultWeightGram" value="{{ old('defaultWeightGram', $s['defaultWeightGram'] ?? 100) }}"></div>
    </div>
    <input type="hidden" name="pickup_enabled" value="0">
    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="pickup_enabled" name="pickup_enabled" value="1" @checked(old('pickup_enabled', $s['pickup']['enabled'] ?? true))><label class="form-check-label" for="pickup_enabled">Izinkan "ambil di toko" (gratis)</label></div>
    <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label" for="pickup_label">Label ambil di toko</label><input class="form-control" id="pickup_label" name="pickup_label" value="{{ old('pickup_label', $s['pickup']['label'] ?? 'Ambil di toko') }}"></div>
        <div class="col-md-8"><label class="form-label" for="pickup_note">Catatan ambil di toko</label><input class="form-control" id="pickup_note" name="pickup_note" value="{{ old('pickup_note', $s['pickup']['note'] ?? '') }}"></div>
    </div>
    <div class="mb-3"><label class="form-label" for="groups">Zona tarif (JSON)</label>
        <textarea class="form-control json" id="groups" name="groups" rows="10" spellcheck="false">{{ old('groups', $groupsJson) }}</textarea>
        <div class="help">Kunci zona dipakai di menu Wilayah Kirim. <code>factor</code> = pengali tarif, <code>etaAdd</code> = tambahan hari estimasi.</div></div>
    <div class="mb-3"><label class="form-label" for="couriers">Kurir &amp; layanan (JSON)</label>
        <textarea class="form-control json" id="couriers" name="couriers" rows="22" spellcheck="false">{{ old('couriers', $couriersJson) }}</textarea>
        <div class="help">Tiap layanan: <code>id, name, note, etaDays [min,maks], base, perKg</code>; opsional <code>groups</code> (batasi zona), <code>maxKg</code>, <code>etaText</code>.</div></div>
    <button class="btn btn-brand" type="submit">Simpan ongkir</button>
</form>
@endsection
