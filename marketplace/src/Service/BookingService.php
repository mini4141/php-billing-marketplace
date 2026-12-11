<?php

namespace App\Service;

use Psr\Log\LoggerInterface;

final class BookingService
{
    public function __construct(
        private readonly Database $db,
        private readonly ListingRepository $listings,
        private readonly Pricing $pricing,
        private readonly BookingPublisher $publisher,
        private readonly AvailabilityCache $availability,
        private readonly LoggerInterface $bookingLogger,
    ) {
    }

    /** Stores the booking, publishes booking.created and returns the stored row. */
    public function create(int $listingId, string $guest, string $from, string $to): array
    {
        $listing = $this->listings->find($listingId) ?? throw new \DomainException("listing $listingId not found");
        $fromDate = new \DateTimeImmutable($from);
        $toDate = new \DateTimeImmutable($to);
        $amount = $this->pricing->total((int) $listing['price'], $fromDate, $toDate);

        $conn = $this->db->connection();
        $conn->insert('booking', [
            'listing_id' => $listingId,
            'guest' => $guest,
            'date_from' => $fromDate->format('Y-m-d'),
            'date_to' => $toDate->format('Y-m-d'),
            'amount' => $amount,
            'status' => 'confirmed',
        ]);
        $id = (int) $conn->lastInsertId();

        $event = [
            'event_id' => bin2hex(random_bytes(16)),
            'type' => BookingPublisher::ROUTING_KEY,
            'occurred_at' => (new \DateTimeImmutable())->format(DATE_ATOM),
            'booking' => [
                'id' => $id, 'listing_id' => $listingId, 'guest' => $guest,
                'from' => $fromDate->format('Y-m-d'), 'to' => $toDate->format('Y-m-d'),
                'amount' => $amount, 'currency' => 'EUR',
            ],
        ];
        $this->publisher->publish($event);
        $this->availability->invalidate($listingId);
        $this->bookingLogger->info('booking.created published', ['booking_id' => $id, 'event_id' => $event['event_id'], 'amount' => $amount]);

        return $event['booking'] + ['status' => 'confirmed', 'event_id' => $event['event_id']];
    }

    /** @return list<array<string,mixed>> */
    public function search(?string $guest, ?string $city): array
    {
        $qb = $this->db->connection()->createQueryBuilder()
            ->select('b.id', 'b.listing_id', 'l.title', 'l.city', 'b.guest', 'b.date_from AS `from`', 'b.date_to AS `to`', 'b.amount', 'b.status')
            ->from('booking', 'b')->join('b', 'listing', 'l', 'l.id = b.listing_id')
            ->orderBy('b.id', 'DESC')->setMaxResults(20);
        if ($guest) {
            $qb->andWhere('b.guest LIKE :guest')->setParameter('guest', "%$guest%");
        }
        if ($city) {
            $qb->andWhere('l.city = :city')->setParameter('city', $city);
        }

        return $qb->fetchAllAssociative();
    }
}
