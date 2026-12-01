<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class SettingTest extends TestCase
{
    public function test_rupiah_format(): void
    {
        require_once __DIR__.'/../../app/Support/helpers.php';
        $this->assertSame('Rp 1.250.000', rupiah(1250000));
        $this->assertSame('Rp 0', rupiah(null));
    }
}
