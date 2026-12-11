<?php

namespace App\Service;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

/**
 * Publishes booking.created to the "bookings" topic exchange. The billing app owns the consumer queue;
 * both sides declare the same durable exchange, queue and binding, so start order does not matter.
 */
final class BookingPublisher
{
    public const EXCHANGE = 'bookings';
    public const QUEUE = 'billing.booking-created';
    public const ROUTING_KEY = 'booking.created';

    public function __construct(private readonly string $rabbitmqUrl)
    {
    }

    public function connect(): AMQPStreamConnection
    {
        $u = parse_url($this->rabbitmqUrl);
        $vhost = isset($u['path']) && '/' !== $u['path'] ? urldecode(substr($u['path'], 1)) : '/';

        return new AMQPStreamConnection($u['host'], $u['port'] ?? 5672, urldecode($u['user'] ?? 'guest'), urldecode($u['pass'] ?? 'guest'), $vhost);
    }

    public static function declareTopology(\PhpAmqpLib\Channel\AMQPChannel $ch): void
    {
        $ch->exchange_declare(self::EXCHANGE, 'topic', false, true, false);
        $ch->queue_declare(self::QUEUE, false, true, false, false);
        $ch->queue_bind(self::QUEUE, self::EXCHANGE, self::ROUTING_KEY);
    }

    /** @param array<string,mixed> $event */
    public function publish(array $event): void
    {
        $conn = $this->connect();
        try {
            $ch = $conn->channel();
            self::declareTopology($ch);
            $msg = new AMQPMessage(json_encode($event), [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                'message_id' => $event['event_id'],
                'type' => self::ROUTING_KEY,
            ]);
            $ch->basic_publish($msg, self::EXCHANGE, self::ROUTING_KEY);
            $ch->close();
        } finally {
            $conn->close();
        }
    }
}
