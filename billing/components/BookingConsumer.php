<?php

namespace app\components;

use app\models\Invoice;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Yii;
use yii\base\Component;

/**
 * Consumes booking.created and creates one invoice per booking. The topology matches the marketplace publisher
 * (exchange "bookings", queue "billing.booking-created"); the contract is the message, never a shared table.
 */
class BookingConsumer extends Component
{
    public const EXCHANGE = 'bookings';
    public const QUEUE = 'billing.booking-created';
    public const ROUTING_KEY = 'booking.created';

    public string $url = '';

    public function connect(): AMQPStreamConnection
    {
        $u = parse_url($this->url);
        $vhost = isset($u['path']) && $u['path'] !== '/' ? urldecode(substr($u['path'], 1)) : '/';

        return new AMQPStreamConnection($u['host'], $u['port'] ?? 5672, urldecode($u['user'] ?? 'guest'), urldecode($u['pass'] ?? 'guest'), $vhost, false, 'AMQPLAIN', null, 'en_US', 5.0, 30.0, null, true, 15);
    }

    public static function declareTopology(AMQPChannel $ch): void
    {
        $ch->exchange_declare(self::EXCHANGE, 'topic', false, true, false);
        $ch->queue_declare(self::QUEUE, false, true, false, false);
        $ch->queue_bind(self::QUEUE, self::EXCHANGE, self::ROUTING_KEY);
    }

    /** Idempotent: a redelivered event returns the invoice that already exists. */
    public function handle(array $event): Invoice
    {
        $b = $event['booking'];
        $existing = Invoice::findOne(['booking_id' => $b['id']]);
        if ($existing !== null) {
            return $existing;
        }
        $invoice = new Invoice([
            'booking_id' => $b['id'],
            'listing_id' => $b['listing_id'],
            'guest' => $b['guest'],
            'amount' => $b['amount'],
            'currency' => $b['currency'] ?? 'EUR',
            'status' => Invoice::STATUS_OPEN,
        ]);
        if (!$invoice->save()) {
            throw new \RuntimeException('invoice not saved: ' . json_encode($invoice->getErrors()));
        }
        Yii::info(['message' => 'invoice created from booking.created', 'invoice_id' => $invoice->id, 'booking_id' => $b['id'], 'amount' => $b['amount'], 'event_id' => $event['event_id'] ?? null], 'app\billing');

        return $invoice;
    }

    /** Consumes until stopped; with $drain it returns once the queue is empty. Returns the number handled. */
    public function run(bool $drain = false): int
    {
        $conn = $this->connect();
        $ch = $conn->channel();
        self::declareTopology($ch);
        $ch->basic_qos(0, 10, false);
        $handled = 0;
        $onMessage = function (AMQPMessage $msg) use (&$handled): void {
            try {
                $this->handle(json_decode($msg->getBody(), true, 512, JSON_THROW_ON_ERROR));
                $msg->ack();
                $handled++;
            } catch (\Throwable $e) {
                Yii::error(['message' => 'booking event failed', 'error' => $e->getMessage()], 'app\billing');
                $msg->nack(false, false); // poison messages are dropped, not looped
            }
        };
        if ($drain) {
            while (($msg = $ch->basic_get(self::QUEUE)) !== null) {
                $onMessage($msg);
            }
        } else {
            Yii::info(['message' => 'consumer started', 'queue' => self::QUEUE], 'app\billing');
            $ch->basic_consume(self::QUEUE, 'billing', false, false, false, false, $onMessage);
            $ch->consume();
        }
        $ch->close();
        $conn->close();

        return $handled;
    }
}
