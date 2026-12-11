<?php

namespace app\tests\integration;

use app\components\BookingConsumer;
use app\models\Invoice;
use PhpAmqpLib\Message\AMQPMessage;
use PHPUnit\Framework\TestCase;
use Yii;

/** Against the MySQL, RabbitMQ and ClickHouse containers: booking.created -> invoice -> signed webhook -> paid -> ClickHouse row. */
final class InvoiceFlowTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        Yii::$app->runAction('migrate/up');
    }

    public function testBookingEventBecomesAPaidInvoiceAndAClickHouseRow(): void
    {
        $bookingId = random_int(1_000_000, 9_999_999);
        $conn = Yii::$app->consumer->connect();
        $ch = $conn->channel();
        BookingConsumer::declareTopology($ch);
        $ch->basic_publish(new AMQPMessage(json_encode(['event_id' => 'it-' . $bookingId, 'booking' => [
            'id' => $bookingId, 'listing_id' => 3, 'guest' => 'it-guest', 'amount' => 28000, 'currency' => 'EUR',
        ]])), BookingConsumer::EXCHANGE, BookingConsumer::ROUTING_KEY);
        $ch->close();
        $conn->close();

        Yii::$app->consumer->run(true);
        $invoice = Invoice::findOne(['booking_id' => $bookingId]);
        self::assertNotNull($invoice);
        self::assertSame('open', $invoice->status);

        $payload = json_encode(['id' => 'evt_it', 'type' => 'payment_intent.succeeded', 'created' => time(), 'data' => ['object' => [
            'id' => 'pi_it_' . $bookingId, 'amount' => 28000, 'currency' => 'eur', 'metadata' => ['invoice_id' => (string) $invoice->id],
        ]]]);
        [$refused] = Yii::$app->payments->handleWebhook($payload, 't=' . time() . ',v1=deadbeef');
        self::assertSame(400, $refused);

        [$status, $body] = Yii::$app->payments->handleWebhook($payload, Yii::$app->signature->sign($payload));
        self::assertSame(200, $status);
        self::assertSame('paid', $body['status']);
        self::assertSame('paid', Invoice::findOne($invoice->id)->status);

        $rows = trim(Yii::$app->clickhouse->query("SELECT count() FROM reporting.payments WHERE payment_id = 'pi_it_$bookingId'"));
        self::assertSame('1', $rows);
    }
}
