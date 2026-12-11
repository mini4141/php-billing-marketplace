<?php

namespace app\components;

use app\models\Invoice;
use Yii;
use yii\base\Component;

/** Applies a signed payment webhook: verify, mark the invoice paid, send the payment to ClickHouse. */
class PaymentService extends Component
{
    /** @return array{0:int,1:array} HTTP status and body */
    public function handleWebhook(string $payload, string $signatureHeader): array
    {
        if (!Yii::$app->signature->verify($payload, $signatureHeader)) {
            Yii::warning(['message' => 'webhook refused: bad signature'], 'app\payments');

            return [400, ['error' => 'invalid signature']];
        }
        $event = json_decode($payload, true);
        if (($event['type'] ?? '') !== 'payment_intent.succeeded') {
            return [200, ['status' => 'ignored', 'type' => $event['type'] ?? null]];
        }
        $intent = $event['data']['object'];
        $invoice = Invoice::findOne((int) ($intent['metadata']['invoice_id'] ?? 0));
        if ($invoice === null) {
            return [404, ['error' => 'invoice not found']];
        }
        if ($invoice->status === Invoice::STATUS_PAID) {
            return [200, ['status' => 'already_paid', 'invoice_id' => $invoice->id]];
        }
        if ((int) $intent['amount'] !== (int) $invoice->amount) {
            return [422, ['error' => 'amount does not match the invoice']];
        }
        $invoice->status = Invoice::STATUS_PAID;
        $invoice->payment_id = $intent['id'];
        $invoice->paid_at = gmdate('Y-m-d H:i:s');
        $invoice->save(false);
        Yii::$app->clickhouse->insert('reporting.payments', [
            'ts' => gmdate('Y-m-d H:i:s', (int) ($event['created'] ?? time())),
            'invoice_id' => $invoice->id,
            'booking_id' => $invoice->booking_id,
            'amount' => $invoice->amount,
            'currency' => $invoice->currency,
            'payment_id' => $intent['id'],
        ]);
        Yii::info(['message' => 'invoice paid', 'invoice_id' => $invoice->id, 'payment_id' => $intent['id'], 'amount' => $invoice->amount], 'app\payments');

        return [200, ['status' => 'paid', 'invoice_id' => $invoice->id]];
    }
}
