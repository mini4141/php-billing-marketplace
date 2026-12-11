<?php

namespace App\Controller;

use App\Service\AvailabilityCache;
use App\Service\ListingRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class ListingController
{
    public function __construct(private readonly ListingRepository $listings, private readonly AvailabilityCache $availability)
    {
    }

    #[Route('/listings', name: 'listings', methods: ['GET'])]
    public function list(): JsonResponse
    {
        return new JsonResponse(['items' => $this->listings->all()]);
    }

    #[Route('/listings/{id}/availability', name: 'listing_availability', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function availability(int $id): JsonResponse
    {
        $this->listings->find($id) ?? throw new NotFoundHttpException("listing $id not found");
        $result = $this->availability->get($id);

        return new JsonResponse($result, 200, ['X-Cache' => strtoupper($result['cache'])]);
    }
}
