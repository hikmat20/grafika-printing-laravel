<?php

namespace App\Support;

/**
 * Saklar API tiruan untuk pengembangan.
 * Selalu mati di produksi, walaupun variabel lingkungannya aktif.
 */
class DevDummy
{
    public static function enabled(): bool
    {
        return app()->environment(['local', 'testing'])
            && (bool) config('services.dev_dummy.enabled', false);
    }

    public static function payment(): bool
    {
        return self::enabled() && config('services.dev_dummy.payment_driver') === 'dummy';
    }

    public static function courier(): bool
    {
        return self::enabled() && config('services.dev_dummy.courier_driver') === 'dummy';
    }
}
