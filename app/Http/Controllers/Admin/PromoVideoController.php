<?php

namespace App\Http\Controllers\Admin;

use App\Models\PromoVideo;
use App\Models\PromoVideoItem;
use App\Support\OptimizedImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PromoVideoController extends CrudController
{
    protected string $model = PromoVideo::class;
    protected string $route = 'promo-videos';
    protected string $title = 'Video Promosi';
    protected string $singular = 'Video';
    protected string $orderBy = 'sort';

    protected string $indexDescription = 'Kelola cerita video promosi yang tampil di beranda. Satu judul dapat berisi beberapa video (seperti story) dengan poster dan tautan opsional.';

    protected array $columns = [
        'title' => 'Judul',
        'poster' => 'Poster',
        'items_count' => 'Jumlah video',
        'is_active' => 'Status',
        'created_at' => 'Dibuat',
    ];

    protected array $searchColumns = ['title', 'description'];

    protected array $formSections = [
        [
            'id' => 'konten', 'title' => 'Judul & Deskripsi', 'icon' => 'file-video',
            'desc' => 'Judul dan deskripsi yang tampil di atas pemutar story.',
            'fields' => ['title', 'description', 'link'],
        ],
        [
            'id' => 'cerita', 'title' => 'Segmen Video Story', 'icon' => 'clapperboard',
            'desc' => 'Tambahkan satu atau beberapa video. Saat dibuka di beranda, video diputar berurutan seperti story WhatsApp atau Instagram.',
            'fields' => ['story_items'],
        ],
        [
            'id' => 'poster', 'title' => 'Poster Kartu', 'icon' => 'image',
            'desc' => 'Gambar yang tampil pada kartu di beranda sebelum story dibuka. Bila kosong, poster segmen pertama dipakai.',
            'fields' => ['poster'],
        ],
        [
            'id' => 'tampilan', 'title' => 'Tampilan & Urutan', 'icon' => 'layout-panel-top',
            'desc' => 'Atur status tampil video di beranda.',
            'fields' => ['is_active'],
        ],
    ];

    protected function with(): array
    {
        return ['items'];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'title', 'label' => 'Judul video', 'type' => 'text', 'rules' => ['required', 'max:150'],
                'placeholder' => 'Contoh: Proses Cetak Banner Kami',
                'help' => 'Judul cerita yang menjelaskan isi video.'],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'rows' => 3,
                'rules' => ['nullable', 'max:300'],
                'placeholder' => 'Cerita singkat tentang video ini.',
                'help' => 'Opsional, tampil di bawah judul. Maksimal 300 karakter.'],
            ['name' => 'link', 'label' => 'Tautan judul', 'type' => 'text',
                'rules' => ['nullable', 'max:255', 'regex:/^(\/(?!\/)|https?:\/\/)/i'],
                'placeholder' => '/layanan/cetak-totebag',
                'help' => 'Opsional. Jika diisi, judul video bisa diklik dan membuka halaman ini. Bisa berupa alamat halaman (diawali /) atau tautan lengkap https://.'],
            ['name' => 'story_items', 'label' => 'Segmen video', 'type' => 'story', 'persist' => false,
                'help' => 'Setiap kartu adalah satu video cerita. Untuk beberapa video, tambahkan kartu baru. Versi HP hanya untuk video yang sama dalam format vertikal 9:16.'],
            ['name' => 'poster', 'label' => 'Poster kartu', 'type' => 'image', 'rules' => ['nullable', 'max:255'],
                'help' => 'Gambar sampul kartu di beranda. Gunakan rasio 16:9. Format JPG, PNG, atau WEBP maksimal 4 MB.'],
            ['name' => 'is_active', 'label' => 'Aktif dan tampil di beranda', 'type' => 'checkbox',
                'help' => 'Matikan untuk menyembunyikan video tanpa menghapusnya.'],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $this->validateItems($request);
        $record = new PromoVideo;
        $this->save($request, $record);
        $this->syncItems($request, $record);

        return redirect()->route('admin.promo-videos.index')->with('status', 'Video ditambahkan.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $this->validateItems($request);
        $record = PromoVideo::findOrFail($id);
        $this->save($request, $record);
        $this->syncItems($request, $record);

        return redirect()->route('admin.promo-videos.index')->with('status', 'Video disimpan.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $record = PromoVideo::with('items')->findOrFail($id);
        foreach ($record->items as $item) {
            $this->deleteFile($item->poster);
            $this->deleteFile($item->video_desktop);
            $this->deleteFile($item->video_mobile);
        }
        $this->deleteFile($record->poster);
        $this->deleteFile($record->video_desktop);
        $this->deleteFile($record->video_mobile);
        $record->delete();

        return redirect()->route('admin.promo-videos.index')->with('status', 'Video dihapus.');
    }

    private function validateItems(Request $request): void
    {
        $request->validate([
            'story_items' => ['nullable', 'array', 'max:30'],
            'story_items.*.id' => ['nullable', 'integer'],
            'story_items.*.caption' => ['nullable', 'string', 'max:200'],
            'story_items.*.poster' => ['nullable', 'string', 'max:255'],
            'story_items.*.video_desktop' => ['nullable', 'string', 'max:255'],
            'story_items.*.video_mobile' => ['nullable', 'string', 'max:255'],
            'story_items.*.poster_file' => ['nullable', 'image', 'max:4096'],
            'story_items.*.desktop_file' => ['nullable', 'mimes:mp4,webm', 'max:51200'],
            'story_items.*.mobile_file' => ['nullable', 'mimes:mp4,webm', 'max:51200'],
            'story_items.*.remove' => ['nullable', 'boolean'],
        ], [
            'story_items.max' => 'Segmen video maksimal 30.',
            'story_items.*.poster_file.image' => 'Poster segmen harus berupa file gambar.',
            'story_items.*.poster_file.max' => 'Poster segmen maksimal 4096 KB.',
            'story_items.*.desktop_file.mimes' => 'Video desktop harus MP4 atau WebM.',
            'story_items.*.desktop_file.max' => 'Video desktop maksimal 50 MB.',
            'story_items.*.mobile_file.mimes' => 'Video mobile harus MP4 atau WebM.',
            'story_items.*.mobile_file.max' => 'Video mobile maksimal 50 MB.',
        ]);
    }

    private function syncItems(Request $request, PromoVideo $record): void
    {
        if (! $request->boolean('story_items_submitted') && ! $request->has('story_items')) {
            return;
        }

        $rows = (array) $request->input('story_items', []);
        $ownIds = $record->items()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $kept = [];
        $position = 0;

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $id = (int) ($row['id'] ?? 0);
            if ($id > 0 && ! in_array($id, $ownIds, true)) {
                throw ValidationException::withMessages(['story_items' => 'Segmen video tidak dikenal. Muat ulang halaman lalu coba lagi.']);
            }

            $item = $id > 0 ? PromoVideoItem::where('promo_video_id', $record->id)->find($id) : null;

            if (! empty($row['remove'])) {
                if ($item) {
                    $this->deleteFile($item->poster);
                    $this->deleteFile($item->video_desktop);
                    $this->deleteFile($item->video_mobile);
                    $item->delete();
                }

                continue;
            }

            $data = [
                'promo_video_id' => $record->id,
                'caption' => trim((string) ($row['caption'] ?? '')) ?: null,
                'poster' => $this->resolveFile($request, $index, $row, 'poster_file', 'poster', 'uploads', true, $item?->poster),
                'video_desktop' => $this->resolveFile($request, $index, $row, 'desktop_file', 'video_desktop', 'promo-videos', false, $item?->video_desktop),
                'video_mobile' => $this->resolveFile($request, $index, $row, 'mobile_file', 'video_mobile', 'promo-videos', false, $item?->video_mobile),
            ];

            if (! $data['video_desktop'] && ! $data['video_mobile']) {
                if ($item) {
                    // Segmen lama tanpa media baru: pertahankan bila masih punya video.
                    if ($item->video_desktop || $item->video_mobile) {
                        $data['video_desktop'] = $item->video_desktop;
                        $data['video_mobile'] = $item->video_mobile;
                    } else {
                        continue;
                    }
                } else {
                    continue;
                }
            }

            $data['sort'] = $position++;

            if ($item) {
                $item->fill($data)->save();
            } else {
                $item = PromoVideoItem::create($data);
            }
            $kept[] = $item->id;
        }

        // Hapus segmen yang tidak lagi dikirim dari formulir (mis. baris dihapus tanpa penanda).
        PromoVideoItem::where('promo_video_id', $record->id)
            ->when($kept, fn ($query) => $query->whereNotIn('id', $kept))
            ->get()
            ->each(function (PromoVideoItem $item) {
                $this->deleteFile($item->poster);
                $this->deleteFile($item->video_desktop);
                $this->deleteFile($item->video_mobile);
                $item->delete();
            });

        // Poster kartu otomatis memakai poster segmen pertama bila belum diatur.
        if (! $record->poster) {
            $firstPoster = PromoVideoItem::where('promo_video_id', $record->id)
                ->whereNotNull('poster')->orderBy('sort')->value('poster');
            if ($firstPoster) {
                $record->forceFill(['poster' => $firstPoster])->save();
            }
        }
    }

    private function resolveFile(Request $request, string|int $index, array $row, string $fileKey, string $pathKey, string $folder, bool $optimize, ?string $current): ?string
    {
        $file = $request->file("story_items.$index.$fileKey");
        if ($file instanceof \Illuminate\Http\UploadedFile) {
            $stored = $optimize
                ? OptimizedImage::store($file, $folder)
                : $file->store($folder, 'public');

            if ($current) {
                $this->deleteFile($current);
            }

            return 'storage/'.$stored;
        }

        $path = trim((string) ($row[$pathKey] ?? ''));

        return $path !== '' ? $path : $current;
    }

    private function deleteFile(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'storage/')) {
            return;
        }

        Storage::disk('public')->delete(Str::after($path, 'storage/'));
    }
}
