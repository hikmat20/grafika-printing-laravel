@extends('admin.layout')
@section('title', ($record->exists ? 'Ubah ' : 'Tambah ').$singular)
@section('content')
<h1>{{ $record->exists ? 'Ubah' : 'Tambah' }} {{ $singular }}</h1>
<form class="admin-card" method="post" enctype="multipart/form-data"
      action="{{ $record->exists ? route("admin.$route.update", $record->getKey()) : route("admin.$route.store") }}">
    @csrf
    @if($record->exists) @method('PUT') @endif
    @foreach($fields as $f)
        @php
            $name = $f['name'];
            $value = old($name, $f['type'] === 'json'
                ? json_encode($record->{$name} ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : ($f['type'] === 'date' ? optional($record->{$name})->format('Y-m-d') : ($record->{$name} ?? ($f['type'] === 'checkbox' ? ! $record->exists : ''))));
        @endphp
        <div class="mb-3">
            @if($f['type'] === 'checkbox')
                <input type="hidden" name="{{ $name }}" value="0">
                <div class="form-check"><input class="form-check-input" type="checkbox" id="f-{{ $name }}" name="{{ $name }}" value="1" @checked($value)><label class="form-check-label" for="f-{{ $name }}">{{ $f['label'] }}</label></div>
            @else
                <label class="form-label" for="f-{{ $name }}">{{ $f['label'] }}</label>
                @if($f['type'] === 'textarea')
                    <textarea class="form-control" id="f-{{ $name }}" name="{{ $name }}" rows="{{ $f['rows'] ?? 4 }}">{{ $value }}</textarea>
                @elseif($f['type'] === 'json')
                    <textarea class="form-control json" id="f-{{ $name }}" name="{{ $name }}" rows="{{ $f['rows'] ?? 6 }}" spellcheck="false">{{ $value }}</textarea>
                @elseif($f['type'] === 'select')
                    <select class="form-select" id="f-{{ $name }}" name="{{ $name }}">
                        @foreach($f['options'] as $k => $label)<option value="{{ $k }}" @selected((string) $value === (string) $k)>{{ $label }}</option>@endforeach
                    </select>
                @elseif($f['type'] === 'image')
                    @if($value)<div class="mb-2"><img src="{{ img($value) }}" alt="" style="max-height:90px;border-radius:8px"></div>@endif
                    <input class="form-control mb-2" id="f-{{ $name }}" name="{{ $name }}" value="{{ $value }}" placeholder="path gambar, mis. assets/images/services/fotocopy.svg">
                    <input class="form-control" type="file" name="{{ $name }}_file" accept="image/*">
                    <div class="help">Isi path atau unggah file baru (maks 4 MB). Unggahan butuh <code>php artisan storage:link</code>.</div>
                @else
                    <input class="form-control" id="f-{{ $name }}" name="{{ $name }}" type="{{ $f['type'] === 'number' ? 'number' : ($f['type'] === 'date' ? 'date' : 'text') }}" value="{{ $value }}">
                @endif
                @isset($f['help'])<div class="help">{{ $f['help'] }}</div>@endisset
            @endif
        </div>
    @endforeach
    <button class="btn btn-brand" type="submit">Simpan</button>
    <a class="btn btn-outline-brand" href="{{ route("admin.$route.index") }}">Batal</a>
</form>
@endsection
