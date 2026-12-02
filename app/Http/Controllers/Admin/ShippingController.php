<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    public function edit(): View
    {
        $s = (array) setting('shipping', []);

        return view('admin.shipping', [
            's' => $s,
            'groupsJson' => json_encode($s['groups'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'couriersJson' => json_encode($s['couriers'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'originLabel' => ['nullable', 'string', 'max:150'],
            'defaultWeightGram' => ['required', 'integer', 'min:1', 'max:100000'],
            'pickup_enabled' => ['nullable', 'boolean'],
            'pickup_label' => ['nullable', 'string', 'max:80'],
            'pickup_note' => ['nullable', 'string', 'max:300'],
            'groups' => ['required', 'json'],
            'couriers' => ['required', 'json'],
        ]);

        $groups = json_decode($v['groups'], true);
        $couriers = json_decode($v['couriers'], true);
        if (! is_array($groups) || ! is_array($couriers)) {
            return back()->withInput()->withErrors(['groups' => 'Zona dan kurir harus berupa JSON yang valid.']);
        }
        foreach ($groups as $key => $g) {
            if (! is_array($g) || ! is_numeric($g['factor'] ?? null)) {
                return back()->withInput()->withErrors(['groups' => "Zona \"$key\" wajib punya angka \"factor\"."]);
            }
        }
        foreach ($couriers as $c) {
            foreach ((array) ($c['services'] ?? []) as $svc) {
                if (! is_numeric($svc['base'] ?? null) || ! is_numeric($svc['perKg'] ?? null)) {
                    return back()->withInput()->withErrors(['couriers' => 'Setiap layanan kurir wajib punya angka "base" dan "perKg".']);
                }
            }
        }

        $old = (array) setting('shipping', []);
        Setting::put('shipping', array_merge($old, [
            'originLabel' => $v['originLabel'] ?? '',
            'defaultWeightGram' => (int) $v['defaultWeightGram'],
            'pickup' => [
                'enabled' => $request->boolean('pickup_enabled'),
                'label' => $v['pickup_label'] ?? 'Ambil di toko',
                'note' => $v['pickup_note'] ?? '',
            ],
            'groups' => $groups,
            'couriers' => $couriers,
        ]));

        return back()->with('status', 'Pengaturan ongkir disimpan.');
    }
}
