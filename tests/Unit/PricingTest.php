<?php

namespace Tests\Unit;

use App\Services\Pricing;
use PHPUnit\Framework\TestCase;

/** Rumus dasar yang tidak butuh database: PPN dan format Rupiah. */
class PricingTest extends TestCase
{
    public function test_ppn_eleven_percent_of_down_payment(): void
    {
        // DP Growth Rp 29.000.000 → PPN 11% = Rp 3.190.000
        $this->assertSame(3_190_000, Pricing::ppn(29_000_000, 11));
    }

    public function test_ppn_is_rounded_to_whole_rupiah(): void
    {
        $this->assertSame(503_250, Pricing::ppn(4_575_000, 11));
        $this->assertSame(0, Pricing::ppn(1_000_000, 0));
    }

    public function test_rupiah_format_uses_dot_thousands_separator(): void
    {
        $this->assertSame('Rp 32.190.000', Pricing::rupiah(32_190_000));
        $this->assertSame('Rp 0', Pricing::rupiah(null));
    }
}
