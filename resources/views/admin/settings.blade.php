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
    <button class="btn btn-brand" type="submit">Simpan pengaturan</button>
</form>
@endsection
