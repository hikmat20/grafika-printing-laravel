<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\OptimizedImage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    /** Palet siap pakai untuk tema situs. */
    public const PALETTES = [
        ['id' => 'sky-blue', 'name' => 'Biru Langit', 'primary' => '#1A6FEB', 'accent' => '#FFC21A'],
        ['id' => 'emerald', 'name' => 'Emerald', 'primary' => '#138A63', 'accent' => '#FFD166'],
        ['id' => 'terracotta', 'name' => 'Terracotta', 'primary' => '#B94E3D', 'accent' => '#F2C078'],
        ['id' => 'violet', 'name' => 'Ungu Violet', 'primary' => '#6951C6', 'accent' => '#F4B942'],
        ['id' => 'ocean', 'name' => 'Biru Laut', 'primary' => '#087E9C', 'accent' => '#FFB84D'],
        ['id' => 'rose', 'name' => 'Rose', 'primary' => '#C44875', 'accent' => '#F7C5D3'],
        ['id' => 'charcoal', 'name' => 'Charcoal', 'primary' => '#334155', 'accent' => '#D8A900'],
        ['id' => 'indigo', 'name' => 'Indigo', 'primary' => '#3949AB', 'accent' => '#FFC857'],
        ['id' => 'forest', 'name' => 'Forest', 'primary' => '#2F6B3F', 'accent' => '#E9B949'],
        ['id' => 'teal', 'name' => 'Teal', 'primary' => '#087F8C', 'accent' => '#FF8A65'],
    ];

    /** Urutan hari (nama Inggris => label Indonesia). */
    public const DAYS = [
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu',
        'Sunday' => 'Minggu',
    ];

    /**
     * Field profil usaha: path di setting "tenant" => metadata tampilan + aturan validasi.
     * type: text | textarea | tel | email | url. max diambil otomatis dari aturan "max:*".
     */
    public const FIELDS = [
        'name' => [
            'label' => 'Nama usaha', 'type' => 'text', 'placeholder' => 'Contoh: Smart Printing',
            'help' => 'Nama resmi usaha. Tampil di header, judul halaman, dan pesan WhatsApp.',
            'rules' => ['required', 'string', 'max:100'], 'completion' => true,
        ],
        'shortName' => [
            'label' => 'Nama pendek', 'type' => 'text', 'placeholder' => 'Contoh: Smart Printing',
            'help' => 'Dipakai di ruang sempit seperti sidebar admin dan label singkat.',
            'rules' => ['nullable', 'string', 'max:50'],
        ],
        'tagline' => [
            'label' => 'Tagline', 'type' => 'text', 'placeholder' => 'Contoh: Solusi Lengkap Kebutuhan Cetak Anda',
            'help' => 'Kalimat singkat di bawah nama usaha pada header.', 'rules' => ['nullable', 'string', 'max:150'],
            'completion' => true,
        ],
        'promoBar' => [
            'label' => 'Teks bar promo', 'type' => 'text', 'placeholder' => 'Contoh: Promo fotocopy 10 lembar gratis setiap Senin',
            'help' => 'Opsional. Teks kecil di bar paling atas situs. Kosongkan untuk menyembunyikan.',
            'rules' => ['nullable', 'string', 'max:200'],
        ],
        'phoneDisplay' => [
            'label' => 'Nomor telepon', 'type' => 'tel', 'mask' => 'phone', 'placeholder' => '0812-3456-7890',
            'help' => 'Boleh 08xx atau +62. Otomatis dirapikan menjadi format 0812-3456-7890.',
            'rules' => ['nullable', 'string', 'max:30'], 'completion' => true,
        ],
        'whatsapp' => [
            'label' => 'Nomor WhatsApp', 'type' => 'tel', 'mask' => 'wa', 'placeholder' => '0812-3456-7890',
            'help' => 'Nomor tujuan tombol pesan WhatsApp. Ketik 08xx atau 628xx, sistem menormalkannya.',
            'rules' => ['nullable', 'string', 'max:30'], 'completion' => true,
        ],
        'email' => [
            'label' => 'Alamat email', 'type' => 'email', 'mask' => 'email', 'placeholder' => 'info@usahakamu.com',
            'help' => 'Email yang tampil di footer dan halaman kontak.', 'rules' => ['nullable', 'email', 'max:150'],
            'completion' => true,
        ],
        'address' => [
            'label' => 'Alamat lengkap', 'type' => 'textarea', 'rows' => 3,
            'placeholder' => 'Nama jalan, nomor, RT/RW, kelurahan, kecamatan, kota, kode pos',
            'help' => 'Tulis selengkap mungkin agar pembeli mudah menemukan toko.',
            'rules' => ['nullable', 'string', 'max:300'], 'completion' => true,
        ],
        'city' => [
            'label' => 'Kota', 'type' => 'text', 'placeholder' => 'Contoh: Jakarta Timur',
            'help' => 'Dipakai untuk keterangan lokasi dan SEO.', 'rules' => ['nullable', 'string', 'max:100'],
            'completion' => true,
        ],
        'mapEmbed' => [
            'label' => 'URL peta (embed)', 'type' => 'url', 'placeholder' => 'https://www.google.com/maps?q=...&output=embed',
            'help' => 'Tautan embed Google Maps (biasanya berakhiran "&output=embed").',
            'rules' => ['nullable', 'url', 'max:2000'],
        ],
        'mapLink' => [
            'label' => 'Tautan peta', 'type' => 'url', 'placeholder' => 'https://maps.google.com/...',
            'help' => 'Tautan yang dibuka saat pembeli mengklik lokasi.', 'rules' => ['nullable', 'url', 'max:2000'],
        ],
        'hero.headline' => [
            'label' => 'Judul hero', 'type' => 'text', 'placeholder' => 'Contoh: Semua Kebutuhan Cetak Anda, Satu Tempat.',
            'help' => 'Kalimat besar pertama yang dilihat pengunjung di beranda.',
            'rules' => ['nullable', 'string', 'max:200'], 'completion' => true,
        ],
        'hero.subheadline' => [
            'label' => 'Subjudul hero', 'type' => 'textarea', 'rows' => 3,
            'placeholder' => 'Jelaskan singkat layanan dan keunggulan usaha Anda.',
            'help' => 'Satu atau dua kalimat pendukung di bawah judul hero.',
            'rules' => ['nullable', 'string', 'max:500'],
        ],
        'home.categoryLayout' => [
            'label' => 'Layout kategori layanan', 'type' => 'select',
            'options' => ['mosaic' => 'Mosaic', 'simple' => 'Kartu sederhana', 'round' => 'Bulat berbaris'],
            'help' => 'Pilih tampilan kategori pada beranda. Kartu sederhana lebih ringkas; bulat berbaris menampilkan ikon kategori 100px.',
            'rules' => ['nullable', 'in:mosaic,simple,round'], 'default' => 'mosaic',
        ],
        'home.categoryRoundMode' => [
            'label' => 'Tampilan kategori bulat', 'type' => 'select',
            'options' => ['slider' => 'Slider satu baris', 'wrap' => 'Dua baris rata tengah'],
            'help' => 'Dipakai saat layout kategori "Bulat berbaris". Slider dapat digeser; dua baris membungkus otomatis dan tetap di tengah.',
            'rules' => ['nullable', 'in:slider,wrap'], 'default' => 'slider',
        ],
        'home.categoryShape' => [
            'label' => 'Bentuk ikon kategori', 'type' => 'select',
            'options' => ['round' => 'Bulat', 'square' => 'Square (kotak lembut)'],
            'help' => 'Dipakai saat layout kategori "Bulat berbaris". Pilih bulat atau square.',
            'rules' => ['nullable', 'in:round,square'], 'default' => 'round',
        ],
        'home.categoryBackground' => [
            'label' => 'Latar ikon kategori', 'type' => 'select',
            'options' => ['solid' => 'Berbingkai', 'transparent' => 'Transparan (tanpa border)'],
            'help' => 'Dipakai saat layout kategori "Bulat berbaris". Transparan menghilangkan border dan latar; gambar tetap zoom saat hover.',
            'rules' => ['nullable', 'in:solid,transparent'], 'default' => 'solid',
        ],
        'cta.title' => [
            'label' => 'Judul ajakan', 'type' => 'text', 'placeholder' => 'Contoh: Siap Mencetak? Pesan Lewat WhatsApp Sekarang',
            'help' => 'Judul pada bagian ajakan (CTA) di bawah halaman.',
            'rules' => ['nullable', 'string', 'max:200'], 'completion' => true,
        ],
        'cta.text' => [
            'label' => 'Teks ajakan', 'type' => 'textarea', 'rows' => 3,
            'placeholder' => 'Kirim file dan kebutuhan Anda. Kami balas dengan rincian harga dan estimasi selesai.',
            'help' => 'Teks pendukung di bawah judul ajakan.',
            'rules' => ['nullable', 'string', 'max:500'],
        ],
        'payment.bankName' => [
            'label' => 'Nama bank', 'type' => 'text', 'placeholder' => 'Contoh: BCA',
            'help' => 'Ditampilkan pada instruksi transfer di halaman pesanan.',
            'rules' => ['nullable', 'string', 'max:50'],
        ],
        'payment.bankAccount' => [
            'label' => 'Nomor rekening', 'type' => 'text', 'placeholder' => 'Contoh: 1234567890',
            'help' => 'Nomor rekening tujuan transfer.', 'rules' => ['nullable', 'string', 'max:50'],
        ],
        'payment.bankHolder' => [
            'label' => 'Atas nama rekening', 'type' => 'text', 'placeholder' => 'Contoh: CV Smart Printing',
            'help' => 'Nama pemilik rekening.', 'rules' => ['nullable', 'string', 'max:100'],
        ],
        'payment.transferNote' => [
            'label' => 'Catatan transfer', 'type' => 'textarea', 'rows' => 2,
            'placeholder' => 'Contoh: Cantumkan kode pesanan pada berita transfer.',
            'help' => 'Petunjuk tambahan untuk pembayaran transfer.', 'rules' => ['nullable', 'string', 'max:300'],
        ],
        'payment.qrisText' => [
            'label' => 'Instruksi QRIS', 'type' => 'textarea', 'rows' => 3,
            'placeholder' => 'Contoh: Scan QRIS yang dikirim admin lewat WhatsApp, lalu unggah bukti bayarnya.',
            'help' => 'Teks yang tampil bila pelanggan memilih QRIS.', 'rules' => ['nullable', 'string', 'max:300'],
        ],
        'payment.note' => [
            'label' => 'Catatan pembayaran', 'type' => 'textarea', 'rows' => 2,
            'placeholder' => 'Contoh: Pesanan diproses setelah pembayaran terverifikasi.',
            'help' => 'Catatan umum di bagian pembayaran halaman pesanan.', 'rules' => ['nullable', 'string', 'max:300'],
        ],
        'payment.refundPolicy' => [
            'label' => 'Kebijakan pembatalan & refund', 'type' => 'textarea', 'rows' => 4,
            'placeholder' => 'Contoh: Pembatalan sebelum produksi dikembalikan penuh. Setelah produksi berjalan, refund maksimal 50%. Kesalahan cetak dari pihak kami dicetak ulang gratis.',
            'help' => 'Tampil di halaman lacak pesanan dan invoice agar pelanggan tahu haknya.',
            'rules' => ['nullable', 'string', 'max:1000'],
        ],
        'payment.taxEnabled' => [
            'label' => 'Aktifkan pajak', 'type' => 'select',
            'options' => ['0' => 'Tidak aktif', '1' => 'Aktif'],
            'help' => 'Bila aktif, pajak dihitung dari subtotal barang saat checkout.',
            'rules' => ['nullable', 'in:0,1'], 'default' => '0',
        ],
        'payment.taxRate' => [
            'label' => 'Tarif pajak (%)', 'type' => 'text', 'placeholder' => 'Contoh: 11',
            'help' => 'Angka persen, misalnya 11 untuk PPN 11%.',
            'rules' => ['nullable', 'numeric', 'min:0', 'max:100'], 'default' => '0',
        ],
        'payment.taxLabel' => [
            'label' => 'Label pajak', 'type' => 'text', 'placeholder' => 'Contoh: PPN',
            'help' => 'Nama pajak yang tampil di rincian dan invoice.',
            'rules' => ['nullable', 'string', 'max:20'], 'default' => 'PPN',
        ],
    ];

    /** Susunan kartu/bagian pada halaman pengaturan. */
    public const SECTIONS = [
        [
            'id' => 'identitas', 'title' => 'Identitas Usaha', 'icon' => 'store',
            'desc' => 'Nama dan tagline yang tampil di bagian atas situs.',
            'fields' => ['name', 'shortName', 'tagline', 'promoBar'],
        ],
        [
            'id' => 'tema', 'title' => 'Palet Warna', 'icon' => 'palette',
            'desc' => 'Pilih warna utama situs atau buat palet brand sendiri.',
            'fields' => [], 'palette' => true,
        ],
        [
            'id' => 'kontak', 'title' => 'Kontak & Lokasi', 'icon' => 'phone',
            'desc' => 'Nomor telepon, WhatsApp, email, dan alamat toko untuk dihubungi pembeli.',
            'fields' => ['phoneDisplay', 'whatsapp', 'email', 'address', 'city', 'mapEmbed', 'mapLink'],
        ],
        [
            'id' => 'jam', 'title' => 'Jam Operasional', 'icon' => 'clock',
            'desc' => 'Atur hari dan jam buka. Tampil di footer dan halaman kontak.',
            'fields' => [], 'hours' => true,
        ],
        [
            'id' => 'hero', 'title' => 'Tampilan Beranda', 'icon' => 'monitor',
            'desc' => 'Atur judul pembuka dan layout kategori pada beranda.',
            'fields' => ['hero.headline', 'hero.subheadline', 'home.categoryLayout', 'home.categoryRoundMode', 'home.categoryShape', 'home.categoryBackground'],
        ],
        [
            'id' => 'cta', 'title' => 'Ajakan WhatsApp', 'icon' => 'message-circle',
            'desc' => 'Bagian ajakan di bawah halaman agar pembeli langsung memesan.',
            'fields' => ['cta.title', 'cta.text'],
        ],
        [
            'id' => 'pembayaran', 'title' => 'Pembayaran', 'icon' => 'wallet',
            'desc' => 'Informasi rekening dan instruksi pembayaran manual untuk pelanggan.',
            'fields' => ['payment.bankName', 'payment.bankAccount', 'payment.bankHolder', 'payment.transferNote', 'payment.qrisText', 'payment.note', 'payment.refundPolicy', 'payment.taxEnabled', 'payment.taxRate', 'payment.taxLabel'],
        ],
        [
            'id' => 'notifikasi', 'title' => 'Notifikasi', 'icon' => 'bell',
            'desc' => 'Tujuan pemberitahuan saat ada pesanan atau pesan kontak baru.',
            'fields' => [],
        ],
    ];

    public function edit(): View
    {
        $values = [];
        foreach (self::FIELDS as $path => $meta) {
            $values[$path] = setting('tenant.'.$path, $meta['default'] ?? '');
        }

        return view('admin.settings', [
            'sections' => self::SECTIONS,
            'fields' => self::FIELDS,
            'values' => $values,
            'hours' => $this->hoursForForm(),
            'dayLabels' => self::DAYS,
            'notify' => [
                'email' => setting('notify.email', ''),
                'whatsapp' => setting('notify.whatsapp', ''),
                'customer_status' => (bool) setting('notify.customer_status', true),
            ],
            'channels' => [
                'Email (SMTP)' => config('mail.default') !== 'log' && config('mail.default') !== 'array',
                'Telegram' => (bool) (config('services.telegram.token') && config('services.telegram.chat_id')),
                'WhatsApp (Fonnte)' => (bool) config('services.fonnte.token'),
            ],
            'completion' => $this->completion($values),
            'palettes' => self::PALETTES,
            'customPalettes' => (array) setting('tenant.customPalettes', []),
            'selectedPalette' => (string) setting('tenant.palette', self::PALETTES[0]['id']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (self::FIELDS as $path => $meta) {
            $rules[str_replace('.', '_', $path)] = $meta['rules'];
        }
        $rules['palette_id'] = ['nullable', 'string', 'max:80'];
        $rules['custom_palettes_json'] = ['nullable', 'json', 'max:20000'];
        $rules['logo_file'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'];
        $rules['remove_logo'] = ['nullable', 'boolean'];
        $rules['notify_email'] = ['nullable', 'email', 'max:150'];
        $rules['notify_whatsapp'] = ['nullable', 'string', 'max:30'];
        $rules['notify_customer_status'] = ['nullable', 'boolean'];
        $rules['hours'] = ['nullable', 'array'];
        $rules['hours.*.opens'] = ['nullable', 'date_format:H:i'];
        $rules['hours.*.closes'] = ['nullable', 'date_format:H:i'];
        $rules['hours.*.closed'] = ['nullable', 'boolean'];

        $attributes = [];
        foreach (self::FIELDS as $path => $meta) {
            $attributes[str_replace('.', '_', $path)] = mb_strtolower($meta['label']);
        }
        $attributes += [
            'notify_email' => 'email penerima notifikasi',
            'notify_whatsapp' => 'WhatsApp admin',
            'hours' => 'jam operasional',
            'logo_file' => 'logo brand',
            'palette_id' => 'palet warna',
            'custom_palettes_json' => 'daftar palet custom',
        ];

        $validated = $request->validate($rules, [
            'required' => ':attribute wajib diisi.',
            'email' => ':attribute harus berupa alamat email yang benar, contoh: nama@usahakamu.com.',
            'url' => ':attribute harus berupa tautan lengkap yang diawali https:// atau http://.',
            'date_format' => ':attribute harus berformat jam 24 jam, contoh 08:00.',
            'boolean' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
            'image' => ':attribute harus berupa file gambar.',
            'mimes' => ':attribute harus berformat JPG, PNG, atau WEBP.',
        ], $attributes);

        // Normalisasi nomor: WhatsApp/telepon disimpan sebagai digit (62...) agar tautan wa.me & tel: konsisten.
        $validated['whatsapp'] = self::normalizePhone($validated['whatsapp'] ?? '');
        $validated['notify_whatsapp'] = self::normalizePhone($validated['notify_whatsapp'] ?? '');
        $validated['phoneDisplay'] = self::formatLocalPhone($validated['phoneDisplay'] ?? '');

        if ($validated['whatsapp'] !== '' && ! preg_match('/^628\d{7,12}$/', $validated['whatsapp'])) {
            throw ValidationException::withMessages(['whatsapp' => 'Nomor WhatsApp harus nomor Indonesia yang diawali 08 atau 628.']);
        }
        if ($validated['notify_whatsapp'] !== '' && ! preg_match('/^628\d{7,12}$/', $validated['notify_whatsapp'])) {
            throw ValidationException::withMessages(['notify_whatsapp' => 'Nomor WhatsApp admin harus diawali 08 atau 628.']);
        }
        if ($validated['phoneDisplay'] !== '' && ! preg_match('/^62\d{7,13}$/', self::normalizePhone($validated['phoneDisplay']))) {
            throw ValidationException::withMessages(['phoneDisplay' => 'Nomor telepon tidak valid. Gunakan 08xx atau +62.']);
        }

        $tenant = (array) setting('tenant', []);
        foreach (array_keys(self::FIELDS) as $path) {
            data_set($tenant, $path, $validated[str_replace('.', '_', $path)] ?? '');
        }
        $tenant['whatsapp'] = $validated['whatsapp'];
        $tenant['phone'] = self::normalizePhone($validated['phoneDisplay'] ?: $validated['whatsapp']);

        $customPalettes = $this->validateCustomPalettes(
            json_decode((string) ($validated['custom_palettes_json'] ?? json_encode($tenant['customPalettes'] ?? [])), true) ?: []
        );
        $paletteId = (string) ($validated['palette_id'] ?? $tenant['palette'] ?? self::PALETTES[0]['id']);
        $palette = $this->findPalette($paletteId, $customPalettes);
        if (! $palette) {
            throw ValidationException::withMessages(['palette_id' => 'Pilih salah satu palet yang tersedia.']);
        }
        $tenant['customPalettes'] = $customPalettes;
        $tenant['palette'] = $palette['id'];
        $tenant['theme'] = self::themeFromColors($palette['primary'], $palette['accent']);

        $currentLogo = (string) ($tenant['logo'] ?? '');
        if ($request->hasFile('logo_file')) {
            $this->deleteUploadedLogo($currentLogo);
            // Logo dipakai sebagai ikon & og:image, jadi tetap PNG (lebih kompatibel) namun ringan.
            $tenant['logo'] = 'storage/'.OptimizedImage::store($request->file('logo_file'), 'branding', 512, 'png');
        } elseif ($request->boolean('remove_logo')) {
            $this->deleteUploadedLogo($currentLogo);
            $tenant['logo'] = null;
        }

        if ($request->has('hours')) {
            [$entries, $summary] = $this->buildHours((array) ($validated['hours'] ?? []));
            $tenant['hours'] = $entries;
            $tenant['hoursSummary'] = $summary;
        }

        Setting::put('tenant', $tenant);
        Setting::put('notify', [
            'email' => $validated['notify_email'] ?? '',
            'whatsapp' => $validated['notify_whatsapp'] ?? '',
            'customer_status' => $request->boolean('notify_customer_status'),
        ]);

        return back()->with('status', 'Pengaturan disimpan.');
    }

    private function deleteUploadedLogo(string $path): void
    {
        if (str_starts_with($path, 'storage/')) {
            Storage::disk('public')->delete(Str::after($path, 'storage/'));
        }
    }

    /** @return array<int, array{id:string,name:string,primary:string,accent:string}> */
    private function validateCustomPalettes(array $palettes): array
    {
        if (count($palettes) > 20) {
            throw ValidationException::withMessages(['custom_palettes_json' => 'Maksimal 20 palet custom dapat disimpan.']);
        }

        $valid = [];
        foreach ($palettes as $palette) {
            if (! is_array($palette)) {
                throw ValidationException::withMessages(['custom_palettes_json' => 'Data palet custom tidak valid.']);
            }

            $id = (string) ($palette['id'] ?? '');
            $name = trim((string) ($palette['name'] ?? ''));
            $primary = strtoupper((string) ($palette['primary'] ?? ''));
            $accent = strtoupper((string) ($palette['accent'] ?? ''));
            if (! preg_match('/^custom-[a-z0-9-]{1,60}$/', $id)
                || $name === ''
                || mb_strlen($name) > 40
                || ! preg_match('/^#[0-9A-F]{6}$/', $primary)
                || ! preg_match('/^#[0-9A-F]{6}$/', $accent)) {
                throw ValidationException::withMessages(['custom_palettes_json' => 'Nama atau warna palet custom tidak valid.']);
            }

            $valid[] = ['id' => $id, 'name' => $name, 'primary' => $primary, 'accent' => $accent];
        }

        return $valid;
    }

    private function findPalette(string $id, array $customPalettes): ?array
    {
        foreach (self::PALETTES as $palette) {
            if ($palette['id'] === $id) {
                return $palette;
            }
        }

        foreach ($customPalettes as $palette) {
            if (($palette['id'] ?? null) === $id) {
                return $palette;
            }
        }

        return null;
    }

    /** @return array<string, string> CSS custom properties derived from the two brand colors. */
    public static function themeFromColors(string $primary, string $accent): array
    {
        $primary = strtoupper($primary);
        $accent = strtoupper($accent);
        $accentRgb = self::hexToRgb($accent);
        $luminance = (($accentRgb[0] * 0.299) + ($accentRgb[1] * 0.587) + ($accentRgb[2] * 0.114)) / 255;

        return [
            '--c-primary' => $primary,
            '--c-primary-dark' => self::mixHex($primary, '#061B3B', 0.34),
            '--c-primary-light' => self::mixHex($primary, '#FFFFFF', 0.89),
            '--c-primary-tint' => self::mixHex($primary, '#FFFFFF', 0.97),
            '--c-accent' => $accent,
            '--c-accent-dark' => self::mixHex($accent, '#241800', 0.55),
            '--c-accent-tint' => self::mixHex($accent, '#FFFFFF', 0.84),
            '--c-on-accent' => $luminance > 0.62 ? '#17130A' : '#FFFFFF',
            '--c-overlay' => self::mixHex(self::mixHex($primary, '#061B3B', 0.34), '#061329', 0.38),
        ];
    }

    /** @return array{0:int,1:int,2:int} */
    private static function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    private static function mixHex(string $first, string $second, float $weight): string
    {
        $a = self::hexToRgb($first);
        $b = self::hexToRgb($second);
        $rgb = [];
        foreach ($a as $index => $value) {
            $rgb[] = (int) round($value * (1 - $weight) + $b[$index] * $weight);
        }

        return sprintf('#%02X%02X%02X', $rgb[0], $rgb[1], $rgb[2]);
    }

    /** @return array{filled:int,total:int,percent:int} */
    private function completion(array $values): array
    {
        $keys = array_keys(array_filter(self::FIELDS, fn ($meta) => ! empty($meta['completion'])));
        $filled = 0;
        foreach ($keys as $key) {
            if (trim((string) ($values[$key] ?? '')) !== '') {
                $filled++;
            }
        }
        $total = count($keys);

        return ['filled' => $filled, 'total' => $total, 'percent' => $total ? (int) round($filled / $total * 100) : 0];
    }

    /** Susun 7 hari untuk form dari setting tenant.hours yang tersimpan (atau nilai bawaan). */
    private function hoursForForm(): array
    {
        $map = [];
        foreach ((array) setting('tenant.hours', []) as $entry) {
            $opens = $entry['opens'] ?? null;
            $closes = $entry['closes'] ?? null;

            // Data lama kadang hanya menyimpan teks "08.00 – 21.00" tanpa opens/closes.
            if ((! $opens || ! $closes) && preg_match('/(\d{1,2})[.:](\d{2}).*?(\d{1,2})[.:](\d{2})/', (string) ($entry['time'] ?? ''), $m)) {
                $opens = sprintf('%02d:%s', $m[1], $m[2]);
                $closes = sprintf('%02d:%s', $m[3], $m[4]);
            }

            $closed = empty($opens) || empty($closes) || (($entry['time'] ?? '') === 'Tutup');
            foreach ((array) ($entry['days'] ?? []) as $day) {
                if (isset(self::DAYS[$day])) {
                    $map[$day] = [
                        'opens' => $closed ? '' : (string) $opens,
                        'closes' => $closed ? '' : (string) $closes,
                        'closed' => $closed,
                    ];
                }
            }
        }

        foreach (array_keys(self::DAYS) as $day) {
            $map[$day] ??= ['opens' => '08:00', 'closes' => '21:00', 'closed' => false];
        }

        return array_merge(array_fill_keys(array_keys(self::DAYS), null), $map);
    }

    /**
     * Bentuk ulang tenant.hours (dikelompokkan per rentang hari) + ringkasan jam buka.
     *
     * @return array{0: array<int,array<string,mixed>>, 1: string}
     */
    private function buildHours(array $input): array
    {
        $groups = [];
        foreach (array_keys(self::DAYS) as $day) {
            $row = $input[$day] ?? [];
            $closed = ! empty($row['closed']);
            $opens = $row['opens'] ?? null;
            $closes = $row['closes'] ?? null;

            if (! $closed && (! $opens || ! $closes)) {
                throw ValidationException::withMessages(['hours' => 'Lengkapi jam buka dan tutup untuk hari '.self::DAYS[$day].'.']);
            }

            $key = $closed ? 'closed' : $opens.'-'.$closes;
            $last = count($groups) - 1;
            if ($last >= 0 && $groups[$last]['key'] === $key) {
                $groups[$last]['days'][] = $day;
            } else {
                $groups[] = ['key' => $key, 'closed' => $closed, 'opens' => $opens, 'closes' => $closes, 'days' => [$day]];
            }
        }

        $entries = [];
        $best = null;
        foreach ($groups as $group) {
            $labels = array_map(fn ($day) => self::DAYS[$day], $group['days']);
            $entries[] = [
                'day' => count($labels) > 1 ? $labels[0].' – '.end($labels) : $labels[0],
                'time' => $group['closed'] ? 'Tutup' : self::timeDisplay($group['opens']).' – '.self::timeDisplay($group['closes']),
                'days' => $group['days'],
                'opens' => $group['closed'] ? null : $group['opens'],
                'closes' => $group['closed'] ? null : $group['closes'],
                'closed' => $group['closed'],
            ];
            if (! $group['closed'] && ($best === null || count($group['days']) > count($best['days']))) {
                $best = $group;
            }
        }

        $summary = $best ? self::timeDisplay($best['opens']).' – '.self::timeDisplay($best['closes']) : 'Tutup';

        return [$entries, $summary];
    }

    /** Ambil hanya digit, lalu normalkan ke awalan 62. */
    private static function normalizePhone(?string $value): string
    {
        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '620')) {
            $digits = '62'.substr($digits, 3);
        }
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /** Format nomor kanonik 62... menjadi tampilan lokal 0812-3456-7890. */
    private static function formatLocalPhone(?string $value): string
    {
        $canonical = self::normalizePhone($value);
        if ($canonical === '') {
            return '';
        }
        $local = str_starts_with($canonical, '62') ? '0'.substr($canonical, 2) : $canonical;
        if (strlen($local) <= 4) {
            return $local;
        }
        $chunks = str_split(substr($local, 4), 4);

        return substr($local, 0, 4).($chunks ? '-'.implode('-', $chunks) : '');
    }

    private static function timeDisplay(string $time): string
    {
        return str_replace(':', '.', $time);
    }
}
