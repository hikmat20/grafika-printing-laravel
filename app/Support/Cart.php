<?php

namespace App\Support;

use App\Models\Service;
use Illuminate\Support\Collection;

/**
 * Keranjang berbasis session. Harga selalu dihitung ulang dari database
 * (klien hanya mengirim slug, pilihan spesifikasi, dan jumlah).
 */
class Cart
{
    public const KEY = 'cart';

    public const MAX_QTY = 100000;

    /** @return array<string, array{slug:string, options:array<string,string>, qty:int}> */
    protected function raw(): array
    {
        return session(self::KEY, []);
    }

    public function add(Service $service, array $options = [], int $qty = 1): string
    {
        $options = $service->normalizeSelection($options);
        $key = md5($service->slug.'|'.json_encode($options));
        $cart = $this->raw();
        $qty = max(1, $qty);
        $current = $cart[$key]['qty'] ?? 0;
        $cart[$key] = ['slug' => $service->slug, 'options' => $options, 'qty' => min(self::MAX_QTY, $current + $qty)];
        session([self::KEY => $cart]);

        return $key;
    }

    public function update(string $key, int $qty): void
    {
        $cart = $this->raw();
        if (! isset($cart[$key])) {
            return;
        }
        if ($qty < 1) {
            unset($cart[$key]);
        } else {
            $cart[$key]['qty'] = min(self::MAX_QTY, $qty);
        }
        session([self::KEY => $cart]);
    }

    public function remove(string $key): void
    {
        $cart = $this->raw();
        unset($cart[$key]);
        session([self::KEY => $cart]);
    }

    /** Hapus beberapa baris sekaligus (mis. barang yang sudah di-checkout). */
    public function removeMany(array $keys): void
    {
        $cart = array_diff_key($this->raw(), array_flip($keys));
        $cart ? session([self::KEY => $cart]) : $this->clear();
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * Baris keranjang beserta layanan dan harga terkini.
     *
     * @return Collection<int, object{key:string, service:Service, options:array, qty:int, unit_price:int, subtotal:int}>
     */
    public function lines(?array $keys = null): Collection
    {
        $cart = $this->raw();
        if ($keys !== null) {
            $cart = array_intersect_key($cart, array_flip($keys));
        }
        if (! $cart) {
            return collect();
        }

        $services = Service::active()->whereIn('slug', collect($cart)->pluck('slug')->unique())->get()->keyBy('slug');

        return collect($cart)->map(function ($row, $key) use ($services) {
            $service = $services->get($row['slug']);
            if (! $service) {
                return null;
            }
            $options = $service->normalizeSelection($row['options']);
            $unit = $service->unitPrice($options);

            return (object) [
                'key' => $key,
                'service' => $service,
                'options' => $options,
                'qty' => (int) $row['qty'],
                'unit_price' => $unit,
                'subtotal' => $unit * (int) $row['qty'],
            ];
        })->filter()->values();
    }

    public function count(): int
    {
        return (int) collect($this->raw())->sum('qty');
    }

    public function total(): int
    {
        return (int) $this->lines()->sum('subtotal');
    }
}
