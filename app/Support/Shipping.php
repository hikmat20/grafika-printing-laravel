<?php

namespace App\Support;

use App\Models\Region;
use Illuminate\Support\Collection;

/**
 * Ongkir berbasis tabel tarif (zona wilayah x kurir). Tarif ada di setting "shipping"
 * (Admin > Ongkir). Untuk tarif kurir sungguhan, ganti `quotes()` dengan panggilan API
 * RajaOngkir / Biteship; sisa alur (validasi, simpan pesanan) tidak perlu berubah.
 *
 * Rumus per layanan: ceil500((base + perKg * kgDitagih) * faktorZona)
 */
class Shipping
{
    /** @param Collection<int, object> $lines baris keranjang dari Cart::lines() */
    public function weightGram(Collection $lines): int
    {
        $default = (int) setting('shipping.defaultWeightGram', 100);

        return (int) $lines->sum(fn ($l) => ($l->service->weight_gram ?: $default) * $l->qty);
    }

    /** Berat ditagih: dibulatkan ke atas per kg, minimal 1 kg. */
    public function billKg(int $grams): int
    {
        return max(1, (int) ceil($grams / 1000 - 1e-9));
    }

    public function pickupEnabled(): bool
    {
        return (bool) setting('shipping.pickup.enabled', true);
    }

    /**
     * Daftar layanan kurir + ongkir ke wilayah, termurah dulu.
     *
     * @return array<int, array{id:string,label:string,note:string,eta:string,cost:int}>
     */
    public function quotes(Region $region, int $billKg): array
    {
        if (DevDummy::courier()) {
            return $this->dummyQuotes($region, $billKg);
        }

        $group = setting('shipping.groups.'.$region->group);
        if (! is_array($group) || ! is_numeric($group['factor'] ?? null)) {
            return [];
        }

        $out = [];
        foreach ((array) setting('shipping.couriers', []) as $c) {
            foreach ((array) ($c['services'] ?? []) as $s) {
                if (! empty($s['groups']) && ! in_array($region->group, $s['groups'], true)) {
                    continue;
                }
                if (! empty($s['maxKg']) && $billKg > (int) $s['maxKg']) {
                    continue;
                }
                $raw = ((float) ($s['base'] ?? 0) + (float) ($s['perKg'] ?? 0) * $billKg) * (float) $group['factor'];
                $out[] = [
                    'id' => ($c['id'] ?? '').':'.($s['id'] ?? ''),
                    'label' => trim(($c['name'] ?? '').' '.($s['name'] ?? '')),
                    'note' => (string) ($s['note'] ?? ''),
                    'eta' => $s['etaText'] ?? $this->etaText((array) ($s['etaDays'] ?? [2, 3]), (int) ($group['etaAdd'] ?? 0)),
                    'cost' => (int) (ceil($raw / 500 - 1e-9) * 500),
                ];
            }
        }
        usort($out, fn ($a, $b) => [$a['cost'], $a['label']] <=> [$b['cost'], $b['label']]);

        return $out;
    }

    /** @return array{id:string,label:string,note:string,eta:string,cost:int}|null */
    public function quote(Region $region, int $billKg, string $courierId): ?array
    {
        foreach ($this->quotes($region, $billKg) as $q) {
            if ($q['id'] === $courierId) {
                return $q;
            }
        }

        return null;
    }

    /**
     * Semua layanan kurir yang dikonfigurasi, tanpa harga.
     * Dipakai sebagai pilihan fallback saat JavaScript nonaktif.
     *
     * @return array<int, array{id:string,label:string,note:string,eta:string}>
     */
    public function allCourierServices(): array
    {
        if (DevDummy::courier()) {
            return [
                ['id' => 'dummy:reg', 'label' => 'Dummy REG (dev)', 'note' => 'Tarif simulasi', 'eta' => '2–3 hari'],
                ['id' => 'dummy:instant', 'label' => 'Dummy Instant (dev)', 'note' => 'Tarif simulasi', 'eta' => 'Hari ini'],
            ];
        }

        $out = [];
        foreach ((array) setting('shipping.couriers', []) as $c) {
            foreach ((array) ($c['services'] ?? []) as $s) {
                $out[] = [
                    'id' => ($c['id'] ?? '').':'.($s['id'] ?? ''),
                    'label' => trim(($c['name'] ?? '').' '.($s['name'] ?? '')),
                    'note' => (string) ($s['note'] ?? ''),
                    'eta' => (string) ($s['etaText'] ?? ''),
                ];
            }
        }

        return $out;
    }

    /** Tarif palsu khusus development; mengikuti faktor zona agar variasinya tetap teruji. */
    protected function dummyQuotes(Region $region, int $billKg): array
    {
        $group = (array) setting('shipping.groups.'.$region->group, []);
        $factor = is_numeric($group['factor'] ?? null) ? (float) $group['factor'] : 1.0;
        $add = (int) ($group['etaAdd'] ?? 0);
        $round = fn (float $value) => (int) (ceil($value / 500 - 1e-9) * 500);

        return [
            [
                'id' => 'dummy:reg', 'label' => 'Dummy REG (dev)', 'note' => 'Tarif simulasi',
                'eta' => $this->etaText([2, 3], $add), 'cost' => $round((9000 + 4000 * $billKg) * $factor),
            ],
            [
                'id' => 'dummy:instant', 'label' => 'Dummy Instant (dev)', 'note' => 'Tarif simulasi',
                'eta' => $this->etaText([0, 0], $add), 'cost' => $round((16000 + 6000 * $billKg) * $factor),
            ],
        ];
    }

    protected function etaText(array $days, int $add): string
    {        $a = (int) ($days[0] ?? 0) + $add;
        $b = (int) ($days[1] ?? $days[0] ?? 0) + $add;
        if ($a === 0 && $b === 0) {
            return 'Hari ini';
        }

        return ($a === $b ? (string) $a : $a.'–'.$b).' hari';
    }
}
