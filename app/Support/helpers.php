<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    /** Ambil pengaturan situs, mis. setting('tenant.name') atau setting('trust', []). */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('rupiah')) {
    function rupiah(int|float|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('wa_url')) {
    /** Tautan wa.me ke nomor toko dengan pesan awal. */
    function wa_url(?string $message = null): string
    {
        $number = preg_replace('/\D+/', '', (string) setting('tenant.whatsapp', ''));
        $url = 'https://wa.me/'.$number;

        return $message ? $url.'?text='.rawurlencode($message) : $url;
    }
}

if (! function_exists('img')) {
    /** URL gambar dari path relatif public/ (mis. "assets/images/..." atau "storage/uploads/..."). */
    function img(?string $path): string
    {
        if (! $path) {
            return asset('assets/images/general/hero.svg');
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }
}

if (! function_exists('asset_v')) {
    /** URL aset dengan versi dari waktu ubah file, agar browser tidak memakai CSS/JS lama setelah diperbarui. */
    function asset_v(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.filemtime($file) : '');
    }
}

if (! function_exists('tanggal_id')) {
    function tanggal_id(?\DateTimeInterface $d): string
    {
        if (! $d) {
            return '';
        }
        $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $d->format('j').' '.$bulan[(int) $d->format('n')].' '.$d->format('Y');
    }
}
