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

    protected string $indexDescription = 'Kelola cerita promosi yang tampil di beranda. Satu judul dapat berisi beberapa story berupa gambar atau video, lengkap dengan caption dan status tampil.';

    protected array $columns = [
        'title' => 'Judul',
        'poster' => 'Poster',
        'items_count' => 'Jumlah story',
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
            'id' => 'cerita', 'title' => 'Poster & Story', 'icon' => 'image',
            'desc' => 'Poster untuk kartu di beranda, lalu tambahkan story berupa gambar atau video. Setiap kotak adalah satu story.',
            'fields' => ['poster', 'story_items'],
        ],
        [
            'id' => 'tampilan', 'title' => 'Status Tampil', 'icon' => 'eye',
            'desc' => 'Atur apakah video promosi ini tampil di beranda.',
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
            ['name' => 'story_items', 'label' => 'Story', 'type' => 'story', 'persist' => false,
                'help' => 'Klik kotak + untuk menambah gambar atau video. Setiap story punya caption dan status tampil sendiri.'],
            ['name' => 'poster', 'label' => 'Poster kartu', 'type' => 'image', 'rules' => ['nullable', 'max:255'],
                'help' => 'Gambar sampul kartu di beranda. Gunakan rasio 16:9. Bila kosong, media story pertama dipakai.'],
            ['name' => 'is_active', 'label' => 'Tampilkan video promosi ini di beranda', 'type' => 'checkbox',
                'help' => 'Matikan untuk menyembunyikan seluruh story tanpa menghapusnya.'],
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
            $this->deleteFile($item->image);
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
            'story_items.*.is_active' => ['nullable', 'boolean'],
            'story_items.*.image' => ['nullable', 'string', 'max:255'],
            'story_items.*.poster' => ['nullable', 'string', 'max:255'],
            'story_items.*.video_desktop' => ['nullable', 'string', 'max:255'],
            'story_items.*.video_mobile' => ['nullable', 'string', 'max:255'],
            'story_items.*.media_file' => [
                'nullable', 'file', 'max:51200',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm',
            ],
            'story_items.*.poster_file' => ['nullable', 'image', 'max:4096'],
            'story_items.*.desktop_file' => ['nullable', 'mimes:mp4,webm', 'max:51200'],
            'story_items.*.mobile_file' => ['nullable', 'mimes:mp4,webm', 'max:51200'],
            'story_items.*.remove' => ['nullable', 'boolean'],
        ], [
            'story_items.max' => 'Story maksimal 30.',
            'story_items.*.media_file.mimetypes' => 'Media story harus berupa gambar (JPG, PNG, WEBP, GIF) atau video (MP4, WebM).',
            'story_items.*.media_file.max' => 'Media story maksimal 50 MB.',
            'story_items.*.poster_file.image' => 'Poster story harus berupa file gambar.',
            'story_items.*.poster_file.max' => 'Poster story maksimal 4096 KB.',
            'story_items.*.desktop_file.mimes' => 'Video harus MP4 atau WebM.',
            'story_items.*.desktop_file.max' => 'Video maksimal 50 MB.',
            'story_items.*.mobile_file.mimes' => 'Video harus MP4 atau WebM.',
            'story_items.*.mobile_file.max' => 'Video maksimal 50 MB.',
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
                throw ValidationException::withMessages(['story_items' => 'Story tidak dikenal. Muat ulang halaman lalu coba lagi.']);
            }

            $item = $id > 0 ? PromoVideoItem::where('promo_video_id', $record->id)->find($id) : null;

            if (! empty($row['remove'])) {
                if ($item) {
                    $this->deleteItemFiles($item);
                    $item->delete();
                }

                continue;
            }

            $image = $this->pathValue($row, 'image', $item?->image);
            $poster = $this->pathValue($row, 'poster', $item?->poster);
            $desktop = $this->pathValue($row, 'video_desktop', $item?->video_desktop);
            $mobile = $this->pathValue($row, 'video_mobile', $item?->video_mobile);

            $mediaFile = $request->file("story_items.$index.media_file");
            if ($mediaFile instanceof \Illuminate\Http\UploadedFile) {
                [$image, $poster, $desktop, $mobile] = $this->replaceMedia(
                    $mediaFile, $index, $image, $poster, $desktop, $mobile
                );
            } else {
                // Dukungan data lama: unggahan terpisah poster/desktop/mobile.
                $posterFile = $request->file("story_items.$index.poster_file");
                if ($posterFile instanceof \Illuminate\Http\UploadedFile) {
                    $this->deleteFile($poster);
                    $poster = 'storage/'.OptimizedImage::store($posterFile, 'uploads');
                }
                $desktopFile = $request->file("story_items.$index.desktop_file");
                if ($desktopFile instanceof \Illuminate\Http\UploadedFile) {
                    $this->deleteFile($desktop);
                    $desktop = 'storage/'.$desktopFile->store('promo-videos', 'public');
                }
                $mobileFile = $request->file("story_items.$index.mobile_file");
                if ($mobileFile instanceof \Illuminate\Http\UploadedFile) {
                    $this->deleteFile($mobile);
                    $mobile = 'storage/'.$mobileFile->store('promo-videos', 'public');
                }
            }

            if (! $image && ! $poster && ! $desktop && ! $mobile) {
                // Baris baru tanpa media: jangan disimpan.
                continue;
            }

            $isActive = array_key_exists('is_active', $row)
                ? $this->booleanValue($row['is_active'])
                : ($item?->is_active ?? true);

            $data = [
                'promo_video_id' => $record->id,
                'caption' => trim((string) ($row['caption'] ?? '')) ?: null,
                'image' => $image,
                'poster' => $poster,
                'video_desktop' => $desktop,
                'video_mobile' => $mobile,
                'is_active' => $isActive,
                'sort' => $position++,
            ];

            if ($item) {
                $item->fill($data)->save();
            } else {
                $item = PromoVideoItem::create($data);
            }
            $kept[] = $item->id;
        }

        // Hapus story yang tidak lagi dikirim dari formulir (mis. baris dihapus tanpa penanda).
        PromoVideoItem::where('promo_video_id', $record->id)
            ->when($kept, fn ($query) => $query->whereNotIn('id', $kept))
            ->get()
            ->each(function (PromoVideoItem $item) {
                $this->deleteItemFiles($item);
                $item->delete();
            });

        // Poster kartu otomatis memakai media story pertama saat data baru dibuat.
        // Pada data lama, jangan isi ulang agar poster yang sengaja dihapus tetap kosong.
        if ($record->wasRecentlyCreated && ! $record->poster) {
            $first = PromoVideoItem::where('promo_video_id', $record->id)
                ->where('is_active', true)
                ->orderBy('sort')->orderBy('id')->first();
            $fallback = $first?->image ?: $first?->poster;
            if ($fallback) {
                $record->forceFill(['poster' => $fallback])->save();
            }
        }
    }

    /**
     * Ganti media story dengan satu unggahan baru (gambar atau video).
     * Video baru menggantikan pasangan desktop/mobile sebelumnya.
     *
     * @return array{0: ?string, 1: ?string, 2: ?string, 3: ?string}
     */
    private function replaceMedia(
        \Illuminate\Http\UploadedFile $file,
        string|int $index,
        ?string $image,
        ?string $poster,
        ?string $desktop,
        ?string $mobile
    ): array {
        if (str_starts_with((string) $file->getMimeType(), 'image/')) {
            if ($file->getSize() > 4 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    "story_items.$index.media_file" => 'Gambar story maksimal 4 MB.',
                ]);
            }

            $newImage = 'storage/'.OptimizedImage::store($file, 'uploads');
            $this->deleteFile($image);
            $this->deleteFile($desktop);
            $this->deleteFile($mobile);
            if ($poster && $poster !== $image) {
                $this->deleteFile($poster);
            }

            // Gambar menjadi media sekaligus poster/thumbnail story.
            return [$newImage, $newImage, null, null];
        }

        $newVideo = 'storage/'.$file->store('promo-videos', 'public');
        $this->deleteFile($image);
        $this->deleteFile($desktop);
        $this->deleteFile($mobile);

        // Poster lama yang ikut menunjuk ke gambar lama tidak dipakai lagi.
        if ($image && $poster === $image) {
            $poster = null;
        }

        return [null, $poster, $newVideo, null];
    }

    private function pathValue(array $row, string $key, ?string $current): ?string
    {
        if (! array_key_exists($key, $row)) {
            return $current;
        }

        $path = trim((string) $row[$key]);

        return $path !== '' ? $path : $current;
    }

    private function booleanValue(mixed $value, bool $default = true): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function deleteItemFiles(PromoVideoItem $item): void
    {
        $this->deleteFile($item->image);
        $this->deleteFile($item->poster);
        $this->deleteFile($item->video_desktop);
        $this->deleteFile($item->video_mobile);
    }

    private function deleteFile(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'storage/')) {
            return;
        }

        Storage::disk('public')->delete(Str::after($path, 'storage/'));
    }
}
