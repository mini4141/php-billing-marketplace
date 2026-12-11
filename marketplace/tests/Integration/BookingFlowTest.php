<?php

namespace App\Tests\Integration;

use App\Service\BookingPublisher;
use App\Service\Redis;
use App\Tests\ApiTestCase;
use PhpAmqpLib\Message\AMQPMessage;

/**
 * Runs against the real MySQL, Redis and RabbitMQ containers (scripts/test-all.sh starts them).
 * Keycloak is replaced by FakeTokenVerifier (config/services_test.yaml); the token path itself runs in the e2e flow.
 */
final class BookingFlowTest extends ApiTestCase
{
    public function testAvailabilityIsServedFromRedisOnTheSecondCall(): void
    {
        $this->container()->get(Redis::class)->client()->del(['availability:2']);

        $first = $this->request('GET', '/listings/2/availability');
        $second = $this->request('GET', '/listings/2/availability');

        self::assertSame('MISS', $first->headers->get('X-Cache'));
        self::assertSame('HIT', $second->headers->get('X-Cache'));
    }

    public function testBookingIsStoredAndPublishedToRabbitMq(): void
    {
        $publisher = $this->container()->get(BookingPublisher::class);
        $conn = $publisher->connect();
        $ch = $conn->channel();
        BookingPublisher::declareTopology($ch);
        // a private queue on the same exchange, so the billing consumer's queue is left alone
        [$probe] = $ch->queue_declare('', false, false, true, true);
        $ch->queue_bind($probe, BookingPublisher::EXCHANGE, BookingPublisher::ROUTING_KEY);

        $res = $this->request('POST', '/bookings', ['listing_id' => 1, 'guest' => 'it-test', 'from' => '2027-03-01', 'to' => '2027-03-04']);
        self::assertSame(201, $res->getStatusCode(), (string) $res->getContent());
        $booking = json_decode($res->getContent(), true);

        $msg = null;
        for ($i = 0; $i < 20 && !$msg instanceof AMQPMessage; ++$i) {
            $msg = $ch->basic_get($probe, true) ?? usleep(100_000);
        }
        $conn->close();
        self::assertInstanceOf(AMQPMessage::class, $msg);
        $event = json_decode($msg->getBody(), true);
        self::assertSame($booking['id'], $event['booking']['id']);
        self::assertSame(37500, $event['booking']['amount']);

        $row = $this->db()->fetchAssociative('SELECT guest, amount FROM booking WHERE id = ?', [$booking['id']]);
        self::assertSame(['guest' => 'it-test', 'amount' => 37500], ['guest' => $row['guest'], 'amount' => (int) $row['amount']]);
    }
}
