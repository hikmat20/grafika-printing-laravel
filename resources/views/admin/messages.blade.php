@extends('admin.layout')
@section('title', 'Pesan Kontak')
@section('content')
<h1>Pesan Kontak</h1>
@forelse($messages as $m)
    <div class="admin-card">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <div><strong>{{ $m->name }}</strong> @if(!$m->is_read)<span class="badge-s">Baru</span>@endif
                <div class="help">{{ $m->phone }} {{ $m->email }} • {{ $m->created_at->format('d/m/Y H:i') }}</div></div>
            <div class="d-flex gap-2">
                <form method="post" action="{{ route('admin.messages.update', $m) }}">@csrf @method('PATCH')<button class="btn btn-outline-brand btn-sm" type="submit">{{ $m->is_read ? 'Tandai belum dibaca' : 'Tandai dibaca' }}</button></form>
                <form method="post" action="{{ route('admin.messages.destroy', $m) }}" onsubmit="return confirm('Hapus pesan ini?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" type="submit">Hapus</button></form>
            </div>
        </div>
        @if($m->subject)<p class="mb-1 mt-2"><strong>{{ $m->subject }}</strong></p>@endif
        <p class="mb-0 mt-2" style="white-space:pre-line">{{ $m->message }}</p>
    </div>
@empty
    <div class="admin-card">Belum ada pesan.</div>
@endforelse
{{ $messages->links() }}
@endsection
