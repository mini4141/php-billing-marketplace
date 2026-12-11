<?php

namespace App\Tests\Unit;

use App\Service\Pricing;
use PHPUnit\Framework\TestCase;

final class PricingTest extends TestCase
{
    public function testTotalIsNightlyPriceTimesNights(): void
    {
        $total = (new Pricing())->total(12500, new \DateTimeImmutable('2026-12-20'), new \DateTimeImmutable('2026-12-23'));

        self::assertSame(37500, $total);
    }
}
