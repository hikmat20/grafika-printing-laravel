<?php

namespace App\Http\Controllers\Admin;

use App\Models\PromoVideo;
use Illuminate\Database\Eloquent\Model;

class PromoVideoController extends CrudController
{
    protected string $model = PromoVideo::class;
    protected string $route = 'promo-videos';
    protected string $title = 'Video Promosi';
    protected string $singular = 'Video';
    protected string $orderBy = 'sort';

    protected string $indexDescription = 'Kelola video promosi yang tampil di beranda. Unggah versi 16:9 untuk desktop dan 9:16 untuk mobile, lengkapi poster yang tampil sebelum video diputar.';

    protected array $columns = [
        'title' => 'Judul',
        'poster' => 'Poster',
        'video_desktop' => 'Video Desktop',
        'video_mobile' => 'Video Mobile',
        'is_active' => 'Status',
        'created_at' => 'Dibuat',
    ];

    protected array $searchColumns = ['title', 'description'];

    protected array $formSections = [
        [
            'id' => 'konten', 'title' => 'Detail Video', 'icon' => 'file-video',
            'desc' => 'Judul dan deskripsi singkat yang tampil di atas pemutar video.',
            'fields' => ['title', 'description', 'link'],
        ],
        [
            'id' => 'media', 'title' => 'File Video & Poster', 'icon' => 'clapperboard',
            'desc' => 'Poster tampil sebelum video diputar. Video desktop ber rasio 16:9, video mobile ber rasio 9:16.',
            'fields' => ['poster', 'video_desktop', 'video_mobile'],
        ],
        [
            'id' => 'tampilan', 'title' => 'Tampilan & Urutan', 'icon' => 'layout-panel-top',
            'desc' => 'Atur status tampil video di beranda.',
            'fields' => ['is_active'],
        ],
    ];

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'title', 'label' => 'Judul video', 'type' => 'text', 'rules' => ['required', 'max:150'],
                'placeholder' => 'Contoh: Proses Cetak Banner Kami',
                'help' => 'Judul yang menjelaskan isi video.'],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'rows' => 3,
                'rules' => ['nullable', 'max:300'],
                'placeholder' => 'Cerita singkat tentang video ini.',
                'help' => 'Opsional, tampil di bawah judul. Maksimal 300 karakter.'],
            ['name' => 'link', 'label' => 'Tautan judul', 'type' => 'text',
                'rules' => ['nullable', 'max:255', 'regex:/^(\/(?!\/)|https?:\/\/)/i'],
                'placeholder' => '/layanan/cetak-totebag',
                'help' => 'Opsional. Jika diisi, judul video bisa diklik dan membuka halaman ini. Bisa berupa alamat halaman (diawali /) atau tautan lengkap https://.'],
            ['name' => 'poster', 'label' => 'Poster video', 'type' => 'image', 'rules' => ['nullable', 'max:255'],
                'help' => 'Gambar yang tampil sebelum video diputar. Gunakan rasio 16:9 untuk desktop. Format JPG, PNG, atau WEBP maksimal 4 MB.'],
            ['name' => 'video_desktop', 'label' => 'Video desktop (16:9)', 'type' => 'video', 'rules' => ['nullable', 'max:255'],
                'help' => 'Video utama untuk layar lebar dengan rasio 16:9. Format MP4 atau WebM maksimal 50 MB.'],
            ['name' => 'video_mobile', 'label' => 'Video mobile (9:16)', 'type' => 'video', 'rules' => ['nullable', 'max:255'],
                'help' => 'Opsional. Video vertikal rasio 9:16 untuk layar ponsel. Jika kosong, video desktop dipakai.'],
            ['name' => 'is_active', 'label' => 'Aktif dan tampil di beranda', 'type' => 'checkbox',
                'help' => 'Matikan untuk menyembunyikan video tanpa menghapusnya.'],
        ];
    }
}
