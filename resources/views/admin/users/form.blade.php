@extends('admin.layout')
@section('title', $user->exists ? 'Kelola Pengguna' : 'Tambah Pengguna')

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-crud.css') }}">
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-users.css') }}">
@endpush

@section('content')
@php
    $isEditing = $user->exists;
    $action = $isEditing ? route('admin.users.update', $user) : route('admin.users.store');
    $selectedPermissions = old('permissions', $user->admin_permissions ?? ['dashboard']);
@endphp
<div class="crud-page users-page">
    <header class="crud-hero users-hero">
        <div class="crud-hero-text">
            <a class="crud-back" href="{{ route('admin.users.index') }}"><i data-lucide="arrow-left" class="i"></i> Kembali ke pengguna</a>
            <h1>{{ $isEditing ? 'Kelola pengguna' : 'Tambah pengguna' }}</h1>
            <p>Buat akun staf dan batasi akses sesuai tugasnya.</p>
        </div>
    </header>

    <form class="users-form" method="post" action="{{ $action }}">
        @csrf
        @if($isEditing) @method('PUT') @endif
        <section class="crud-card users-card">
            <div class="users-card-head"><div><strong>Informasi akun</strong><span>Identitas untuk masuk ke panel admin.</span></div></div>
            <div class="users-form-grid">
                <label class="users-field"><span>Nama lengkap</span>
                    <input class="form-control" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required>
                    @error('name')<small class="users-error">{{ $message }}</small>@enderror
                </label>
                <label class="users-field"><span>Email login</span>
                    <input class="form-control" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="150" required>
                    @error('email')<small class="users-error">{{ $message }}</small>@enderror
                </label>
                <label class="users-field"><span>{{ $isEditing ? 'Kata sandi baru (opsional)' : 'Kata sandi awal' }}</span>
                    <input class="form-control" type="password" name="password" minlength="8" {{ $isEditing ? '' : 'required' }} autocomplete="new-password">
                    <small>{{ $isEditing ? 'Kosongkan jika tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter.' }}</small>
                    @error('password')<small class="users-error">{{ $message }}</small>@enderror
                </label>
            </div>
        </section>

        @if($user->is_super_admin)
            <section class="crud-card users-card users-super-note">
                <i data-lucide="shield-check" class="i"></i>
                <div><strong>Akun superadmin</strong><p>Akun ini memiliki akses ke semua modul. Status superadmin tidak dapat diubah dari form ini.</p></div>
            </section>
        @else
            <section class="crud-card users-card">
                <div class="users-card-head"><div><strong>Akses panel & modul</strong><span>Pengguna nonaktif tidak dapat membuka halaman admin.</span></div></div>
                <label class="users-admin-toggle">
                    <input type="checkbox" name="is_admin" value="1" @checked((bool) old('is_admin', $user->exists ? $user->is_admin : true))>
                    <span><strong>Aktifkan akses panel admin</strong><small>Matikan untuk menonaktifkan akses akun tanpa menghapusnya.</small></span>
                </label>
                @error('is_admin')<p class="users-error">{{ $message }}</p>@enderror

                <div class="users-module-grid">
                    @foreach($modules as $key => $module)
                        @if($key === 'dashboard')
                            <label class="users-module is-fixed">
                                <input type="checkbox" checked disabled>
                                <input type="hidden" name="permissions[]" value="dashboard">
                                <span><strong>{{ $module['label'] }}</strong><small>Selalu tersedia untuk staf admin.</small></span>
                            </label>
                        @else
                            <label class="users-module">
                                <input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $selectedPermissions, true))>
                                <span><strong>{{ $module['label'] }}</strong><small>Akses halaman dan tindakan modul ini.</small></span>
                            </label>
                        @endif
                    @endforeach
                </div>
                @error('permissions')<p class="users-error">{{ $message }}</p>@enderror
                @error('permissions.*')<p class="users-error">{{ $message }}</p>@enderror
            </section>
        @endif

        <div class="users-form-actions">
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-brand">Batal</a>
            <button type="submit" class="btn btn-brand"><i data-lucide="save" class="i"></i> Simpan pengguna</button>
        </div>
    </form>
</div>
@endsection
