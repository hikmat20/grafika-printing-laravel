@extends('admin.layout')
@section('title', $title)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">{{ $title }}</h1>
    <a class="btn btn-brand" href="{{ route("admin.$route.create") }}">+ Tambah {{ $singular }}</a>
</div>
<div class="admin-card" style="overflow-x:auto">
    <table>
        <thead><tr>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach<th></th></tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr>
                @foreach($columns as $field => $label)
                    @php $v = data_get($row, $field); @endphp
                    <td>
                        @if(is_bool($v))<span class="badge-s {{ $v ? 'ok' : 'no' }}">{{ $v ? 'Ya' : 'Tidak' }}</span>
                        @elseif($v instanceof \DateTimeInterface){{ $v->format('d/m/Y') }}
                        @elseif($field === 'price_from'){{ rupiah($v) }}
                        @else{{ \Illuminate\Support\Str::limit((string) $v, 70) }}@endif
                    </td>
                @endforeach
                <td class="text-end text-nowrap">
                    <a class="btn btn-outline-brand btn-sm" href="{{ route("admin.$route.edit", $row->getKey()) }}">Ubah</a>
                    <form class="d-inline" method="post" action="{{ route("admin.$route.destroy", $row->getKey()) }}" onsubmit="return confirm('Hapus {{ $singular }} ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ count($columns) + 1 }}">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $rows->links() }}
</div>
@endsection
