<?php

namespace App\Service;

/** Booking total: nightly price times nights, in cents. */
final class Pricing
{
    public function nights(\DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        $nights = (int) $from->diff($to)->format('%r%a');
        if ($nights < 1) {
            throw new \InvalidArgumentException('"to" must be after "from"');
        }

        return $nights;
    }

    public function total(int $nightlyPriceCents, \DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        return $nightlyPriceCents * $this->nights($from, $to);
    }
}
