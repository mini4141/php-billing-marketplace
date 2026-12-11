<?php

namespace App\Controller;

use App\Service\BookingService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class BookingController
{
    public function __construct(private readonly BookingService $bookings)
    {
    }

    #[Route('/bookings', name: 'booking_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $in = json_decode($request->getContent(), true);
        if (!is_array($in) || !isset($in['listing_id'], $in['from'], $in['to'])) {
            throw new BadRequestHttpException('listing_id, from and to are required');
        }
        $guest = (string) ($in['guest'] ?? $request->attributes->get('user')['name']);
        $booking = $this->bookings->create((int) $in['listing_id'], $guest, (string) $in['from'], (string) $in['to']);

        return new JsonResponse($booking, 201);
    }

    #[Route('/bookings', name: 'booking_search', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        return new JsonResponse(['items' => $this->bookings->search($request->query->get('guest'), $request->query->get('city'))]);
    }
}
