@extends('admin.layout')
@section('title', 'Pengaturan Akun')

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-crud.css') }}">
@endpush

@section('content')
<div class="crud-page crud-form-page" data-image-base="/storage/">
    <header class="crud-hero">
        <div class="crud-hero-text">
            <a class="crud-back" href="{{ route('admin.dashboard') }}">
                <i data-lucide="arrow-left" class="i"></i> Kembali ke Dasbor
            </a>
            <span class="page-eyebrow"><i data-lucide="user-cog" class="i"></i> Pengaturan</span>
            <h1>Pengaturan Akun</h1>
            <p>Ubah nama, email, foto profil, dan kata sandi akun admin Anda. Perubahan langsung tampil di sidebar panel admin.</p>
        </div>
        <div class="crud-hero-actions">
            <a class="btn btn-outline-brand" href="{{ route('home') }}" target="_blank" rel="noopener">
                <i data-lucide="external-link" class="i"></i><span>Lihat situs</span>
            </a>
            <button type="submit" form="crud-form" class="btn btn-brand">
                <i data-lucide="save" class="i"></i><span>Simpan</span>
            </button>
        </div>
    </header>

    <div class="crud-form-layout">
        <form id="crud-form" class="crud-form-main" method="post" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" novalidate>
            @csrf @method('PUT')

            <section class="crud-card crud-section">
                <div class="crud-section-head">
                    <span class="crud-section-ico"><i data-lucide="user" class="i"></i></span>
                    <div class="crud-section-title">
                        <span class="crud-step">Bagian 1</span>
                        <h2>Profil admin</h2>
                        <p>Informasi dasar yang mengidentifikasi Anda di panel admin.</p>
                    </div>
                </div>

                <div class="crud-section-body">
                    <div class="crud-fields">
                        <div class="crud-field {{ $errors->has('name') ? 'has-error' : '' }}" data-required-field>
                            <div class="crud-label-row">
                                <label class="crud-label" for="name">Nama lengkap</label>
                                <span class="crud-required">Wajib</span>
                                <span class="crud-count" data-count-for="name">{{ mb_strlen(old('name', $user->name)) }}/100</span>
                            </div>
                            <input class="crud-input" id="name" name="name" type="text"
                                   value="{{ old('name', $user->name) }}" maxlength="100" required autocomplete="name">
                            <p class="crud-help">Nama yang ditampilkan pada kartu pengguna di sidebar.</p>
                            @error('name')<p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                        </div>

                        <div class="crud-field {{ $errors->has('email') ? 'has-error' : '' }}" data-required-field>
                            <div class="crud-label-row">
                                <label class="crud-label" for="email">Email</label>
                                <span class="crud-required">Wajib</span>
                                <span class="crud-count" data-count-for="email">{{ mb_strlen(old('email', $user->email)) }}/150</span>
                            </div>
                            <input class="crud-input" id="email" name="email" type="email"
                                   value="{{ old('email', $user->email) }}" maxlength="150" required autocomplete="email">
                            <p class="crud-help">Dipakai untuk masuk ke panel admin. Harus unik.</p>
                            @error('email')<p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                        </div>
                    </div>

                    <hr style="border:0;border-top:1px dashed var(--cr-border, #E3E8EF);margin:1.25rem 0;">

                    <div class="crud-field crud-field-image {{ $errors->has('avatar_file') ? 'has-error' : '' }}" data-image-field>
                        <div class="crud-label-row">
                            <label class="crud-label" for="avatar_file">Foto profil (avatar)</label>
                            <span class="crud-tag">Opsional</span>
                        </div>

                        <div class="crud-dropzone" tabindex="0" role="button"
                             aria-label="Unggah avatar: klik untuk memilih file, tarik ke sini, atau tempel gambar"
                             data-dropzone data-max-file-bytes="2097152">
                            <input type="file" class="crud-file" id="avatar_file" name="avatar_file"
                                   accept="image/jpeg,image/png,image/webp" data-image-input>

                            <div class="crud-drop-empty" data-drop-empty @if($user->avatar) hidden @endif>
                                <span class="crud-drop-ico"><i data-lucide="image-plus" class="i"></i></span>
                                <strong>Tarik & lepas avatar di sini</strong>
                                <p>atau <span>pilih dari perangkat</span> — bisa juga tempel dengan <kbd>Ctrl</kbd> + <kbd>V</kbd></p>
                                <small>JPG, PNG, atau WEBP · maksimal 2 MB</small>
                            </div>

                            <div class="crud-drop-preview" data-drop-preview @if(! $user->avatar) hidden @endif>
                                <img src="{{ $user->avatar ? img($user->avatar) : '' }}" alt="Pratinjau avatar" data-image-preview>
                                <div class="crud-drop-overlay">
                                    <button type="button" class="crud-mini-btn" data-image-browse>
                                        <i data-lucide="refresh-cw" class="i"></i> Ganti
                                    </button>
                                    <button type="button" class="crud-mini-btn is-danger" data-image-remove>
                                        <i data-lucide="trash-2" class="i"></i> Hapus
                                    </button>
                                </div>
                            </div>

                            <span class="crud-drop-badge" data-image-count>{{ $user->avatar ? 'Avatar tersimpan' : 'Belum ada avatar' }}</span>
                        </div>

                        <input type="hidden" name="avatar_path" value="{{ old('avatar_path', $user->avatar) }}" data-image-path>
                        <input type="hidden" name="remove_avatar" value="0" data-remove-avatar>

                        <p class="crud-help">Bila kosong, avatar bawaan yang akan tampil. Gambar disimpan di <code>storage/app/public/avatars</code>.</p>
                        @error('avatar_file')<p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="crud-card crud-section">
                <div class="crud-section-head">
                    <span class="crud-section-ico"><i data-lucide="key-round" class="i"></i></span>
                    <div class="crud-section-title">
                        <span class="crud-step">Bagian 2</span>
                        <h2>Kata sandi</h2>
                        <p>Kosongkan semua kolom bila kata sandi tidak ingin diubah.</p>
                    </div>
                </div>

                <div class="crud-section-body">
                    <div class="crud-fields">
                        <div class="crud-field {{ $errors->has('current_password') ? 'has-error' : '' }}">
                            <div class="crud-label-row">
                                <label class="crud-label" for="current_password">Kata sandi saat ini</label>
                                <span class="crud-tag">Perlu untuk ganti sandi</span>
                            </div>
                            <input class="crud-input" id="current_password" name="current_password" type="password"
                                   autocomplete="current-password" placeholder="••••••••">
                            <p class="crud-help">Wajib diisi hanya bila Anda membuat kata sandi baru.</p>
                            @error('current_password')<p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                        </div>

                        <div class="crud-field {{ $errors->has('password') ? 'has-error' : '' }}">
                            <div class="crud-label-row">
                                <label class="crud-label" for="password">Kata sandi baru</label>
                                <span class="crud-count" data-count-for="password">0</span>
                            </div>
                            <input class="crud-input" id="password" name="password" type="password"
                                   autocomplete="new-password" placeholder="Minimal 8 karakter">
                            <p class="crud-help">Gunakan kombinasi huruf dan angka agar lebih aman.</p>
                            @error('password')<p class="crud-error"><i data-lucide="alert-circle" class="i"></i> {{ $message }}</p>@enderror
                        </div>

                        <div class="crud-field">
                            <div class="crud-label-row">
                                <label class="crud-label" for="password_confirmation">Ulangi kata sandi baru</label>
                            </div>
                            <input class="crud-input" id="password_confirmation" name="password_confirmation" type="password"
                                   autocomplete="new-password" placeholder="Sama seperti di atas">
                            <p class="crud-help">Isi persis sama dengan kata sandi baru.</p>
                        </div>
                    </div>
                </div>
            </section>

            <div class="crud-save-bar">
                <p class="crud-save-text">
                    <i data-lucide="info" class="i"></i>
                    <span data-save-hint>Tidak ada perubahan baru.</span>
                </p>
                <div class="crud-save-actions">
                    <a class="btn btn-ghost" href="{{ route('admin.dashboard') }}">Batal</a>
                    <button class="btn btn-brand" type="submit">
                        <i data-lucide="save" class="i"></i> Simpan perubahan
                    </button>
                </div>
            </div>
        </form>

        <aside class="crud-form-side">
            <div class="crud-side-card">
                <h3><i data-lucide="shield-check" class="i"></i> Akun Anda</h3>
                <div class="crud-side-meta">
                    <dl>
                        <div><dt>Nama</dt><dd>{{ $user->name }}</dd></div>
                        <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                        <div><dt>Peran</dt><dd>{{ $user->is_admin ? 'Administrator' : 'Pengguna' }}</dd></div>
                        <div><dt>Bergabung</dt><dd>{{ $user->created_at?->format('d M Y') ?? '—' }}</dd></div>
                    </dl>
                </div>
            </div>

            <div class="crud-side-card">
                <h3><i data-lucide="lightbulb" class="i"></i> Tips keamanan</h3>
                <ul style="margin:0;padding-left:1.1rem;color:var(--cr-muted,#5B6675);font-size:.78rem;line-height:1.7">
                    <li>Gunakan email yang bisa Anda akses untuk pulihkan akun.</li>
                    <li>Ubah kata sandi berkala dan jangan bagikan ke orang lain.</li>
                    <li>Keluar dari panel admin bila selesai bekerja.</li>
                </ul>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/admin-crud.js') }}"></script>
<script>
(function () {
    'use strict';
    var flag = document.querySelector('[data-remove-avatar]');
    var path = document.querySelector('[data-image-path]');
    var file = document.querySelector('[data-image-input]');
    var remove = document.querySelector('[data-image-remove]');
    if (!flag) { return; }

    if (remove) {
        remove.addEventListener('click', function () { flag.value = '1'; });
    }
    if (file) {
        file.addEventListener('change', function () {
            if (file.files && file.files.length) { flag.value = '0'; }
        });
    }
    if (path) {
        path.addEventListener('input', function () { flag.value = path.value ? '0' : '1'; });
    }
})();
</script>
@endpush
