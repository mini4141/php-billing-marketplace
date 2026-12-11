<?php

namespace App\Service;

/** Redis cache over the MySQL availability query. A booking invalidates its listing's entry. */
final class AvailabilityCache
{
    private const TTL = 300;

    public function __construct(private readonly Redis $redis, private readonly ListingRepository $listings)
    {
    }

    /** @return array{listing_id:int, booked:list<array>, cache:string} */
    public function get(int $listingId): array
    {
        $key = "availability:$listingId";
        $cached = $this->redis->client()->get($key);
        if (null !== $cached) {
            return ['listing_id' => $listingId, 'booked' => json_decode($cached, true), 'cache' => 'hit'];
        }
        $booked = $this->listings->bookedRanges($listingId);
        $this->redis->client()->setex($key, self::TTL, json_encode($booked));

        return ['listing_id' => $listingId, 'booked' => $booked, 'cache' => 'miss'];
    }

    public function invalidate(int $listingId): void
    {
        $this->redis->client()->del(["availability:$listingId"]);
    }
}
