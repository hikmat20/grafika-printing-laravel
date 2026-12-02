<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /** Field profil usaha yang bisa diubah: path di setting "tenant" => label. */
    public const FIELDS = [
        'name' => 'Nama usaha',
        'shortName' => 'Nama pendek',
        'tagline' => 'Tagline',
        'phoneDisplay' => 'Telepon (tampilan)',
        'whatsapp' => 'Nomor WhatsApp (format 628xxx, tanpa +)',
        'email' => 'Email',
        'address' => 'Alamat lengkap',
        'city' => 'Kota',
        'hoursSummary' => 'Jam buka (ringkas)',
        'promoBar' => 'Teks bar promo (opsional)',
        'hero.headline' => 'Judul hero',
        'hero.subheadline' => 'Subjudul hero',
        'cta.title' => 'Judul ajakan (CTA) WhatsApp',
        'cta.text' => 'Teks ajakan (CTA) WhatsApp',
        'mapEmbed' => 'URL peta (embed Google Maps)',
        'mapLink' => 'Tautan peta',
    ];

    public function edit(): View
    {
        $values = [];
        foreach (array_keys(self::FIELDS) as $path) {
            $values[$path] = setting('tenant.'.$path, '');
        }

        return view('admin.settings', [
            'fields' => self::FIELDS, 'values' => $values,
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
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (array_keys(self::FIELDS) as $path) {
            $rules[str_replace('.', '_', $path)] = ['nullable', 'string', 'max:1000'];
        }
        $rules['notify_email'] = ['nullable', 'email', 'max:150'];
        $rules['notify_whatsapp'] = ['nullable', 'string', 'max:30'];
        $rules['notify_customer_status'] = ['nullable', 'boolean'];
        $validated = $request->validate($rules);

        $tenant = (array) setting('tenant', []);
        foreach (array_keys(self::FIELDS) as $path) {
            data_set($tenant, $path, $validated[str_replace('.', '_', $path)] ?? '');
        }
        if (! empty($tenant['whatsapp'])) {
            $tenant['whatsapp'] = preg_replace('/\D+/', '', $tenant['whatsapp']);
        }

        Setting::put('tenant', $tenant);
        Setting::put('notify', [
            'email' => $validated['notify_email'] ?? '',
            'whatsapp' => $validated['notify_whatsapp'] ?? '',
            'customer_status' => $request->boolean('notify_customer_status'),
        ]);

        return back()->with('status', 'Pengaturan disimpan.');
    }
}
