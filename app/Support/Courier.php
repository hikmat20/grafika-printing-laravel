<?php

namespace App\Support;

/** Tautan halaman pelacakan resmi kurir (tanpa integrasi API). */
class Courier
{
    protected const TRACKING = [
        'jne' => 'https://www.jne.co.id/id/tracking/trace',
        'jnt' => 'https://www.jet.co.id/track',
        'jet' => 'https://www.jet.co.id/track',
        'sicepat' => 'https://www.sicepat.com/checkAwb',
        'pos' => 'https://www.posindonesia.co.id/id/tracking',
        'anteraja' => 'https://anteraja.id/tracking',
        'ninja' => 'https://www.ninjaxpress.co/id-id/track',
        'lion' => 'https://lionparcel.com/tracking',
        'wahana' => 'https://www.wahana.com/tracking',
        'tiki' => 'https://tiki.id/resi',
        'spx' => 'https://spx.co.id/track',
        'paxel' => 'https://paxel.co/tracking',
    ];

    public static function trackingUrl(?string $courierCode, ?string $resi): ?string
    {
        if (! $courierCode || ! $resi) {
            return null;
        }

        $id = strtolower(explode(':', $courierCode)[0]);

        return self::TRACKING[$id] ?? null;
    }
}
