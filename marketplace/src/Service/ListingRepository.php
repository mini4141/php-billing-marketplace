<?php

namespace App\Service;

final class ListingRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        return $this->db->connection()->fetchAllAssociative('SELECT id, title, city, price FROM listing ORDER BY id');
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $row = $this->db->connection()->fetchAssociative('SELECT id, title, city, price FROM listing WHERE id = ?', [$id]);

        return false === $row ? null : $row;
    }

    /** Booked date ranges for a listing (the availability source of truth). */
    public function bookedRanges(int $listingId): array
    {
        return $this->db->connection()->fetchAllAssociative(
            'SELECT date_from AS `from`, date_to AS `to` FROM booking WHERE listing_id = ? AND status <> ? ORDER BY date_from',
            [$listingId, 'cancelled'],
        );
    }
}
