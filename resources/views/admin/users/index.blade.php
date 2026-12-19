@extends('admin.layout')
@section('title', 'Pengguna')

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-crud.css') }}">
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-users.css') }}">
@endpush

@section('content')
<div class="crud-page users-page">
    <header class="crud-hero users-hero">
        <div class="crud-hero-text">
            <span class="page-eyebrow"><i data-lucide="shield-check" class="i"></i> Administrasi</span>
            <h1>Pengguna & Hak Akses</h1>
            <p>Kelola akun staf admin dan tentukan bagian panel yang dapat mereka akses.</p>
        </div>
        <div class="crud-hero-actions">
            <a href="{{ route('admin.users.create') }}" class="btn btn-brand"><i data-lucide="user-plus" class="i"></i><span>Tambah pengguna</span></a>
        </div>
    </header>

    <section class="crud-card users-card">
        <div class="users-card-head">
            <div><strong>Daftar pengguna</strong><span>{{ $users->total() }} akun</span></div>
            <p>Akun superadmin utama dilindungi dan tidak dapat dihapus dari halaman ini.</p>
        </div>
        <div class="users-table-wrap">
            <table class="users-table">
                <thead><tr><th>Pengguna</th><th>Status</th><th>Hak akses</th><th class="users-actions-head">Aksi</th></tr></thead>
                <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <div class="users-person">
                                <img src="{{ $user->avatarUrl() }}" alt="" width="40" height="40">
                                <span><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></span>
                            </div>
                        </td>
                        <td>
                            @if($user->is_super_admin)
                                <span class="users-badge is-super">Superadmin</span>
                            @elseif($user->is_admin)
                                <span class="users-badge is-admin">Admin staf</span>
                            @else
                                <span class="users-badge is-inactive">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            @if($user->is_super_admin)
                                <span class="users-access-all">Semua modul</span>
                            @elseif($user->is_admin)
                                <div class="users-permissions">
                                    @foreach($user->admin_permissions ?? [] as $permission)
                                        <span>{{ \App\Models\User::ADMIN_MODULES[$permission]['label'] ?? $permission }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="users-muted">Tidak ada akses panel</span>
                            @endif
                        </td>
                        <td class="users-actions">
                            @if(!$user->is_super_admin || $user->is(auth()->user()))
                                <a class="crud-act crud-act-edit" href="{{ route('admin.users.edit', $user) }}" title="Kelola akun"><i data-lucide="pencil" class="i"></i><span>Kelola</span></a>
                            @endif
                            @unless($user->is_super_admin || $user->is(auth()->user()))
                                <form method="post" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Hapus akun {{ addslashes($user->name) }}?')">
                                    @csrf @method('DELETE')
                                    <button class="crud-act crud-act-delete" type="submit" title="Hapus akun"><i data-lucide="trash-2" class="i"></i><span>Hapus</span></button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="users-empty">Belum ada akun pengguna.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())<div class="users-pagination">{{ $users->links('pagination::bootstrap-5') }}</div>@endif
    </section>
</div>
@endsection
