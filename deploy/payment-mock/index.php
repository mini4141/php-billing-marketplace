<?php
/**
 * Local stand-in for a payment provider (Stripe-style, test mode only). POST /pay {"invoice_id":..,"amount":..}
 * builds a payment_intent.succeeded event, signs it with the shared webhook secret and delivers it to billing.
 * {"bad_signature": true} sends a wrong signature, to show that billing refuses it.
 */
header('Content-Type: application/json');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/healthz') {
    echo json_encode(['status' => 'ok', 'service' => 'payment-mock']);
    return;
}
if ($path !== '/pay' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(404);
    echo json_encode(['error' => 'POST /pay']);
    return;
}
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$t = time();
$event = [
    'id' => 'evt_' . bin2hex(random_bytes(12)),
    'object' => 'event',
    'type' => 'payment_intent.succeeded',
    'created' => $t,
    'livemode' => false,
    'data' => ['object' => [
        'id' => 'pi_' . bin2hex(random_bytes(12)),
        'object' => 'payment_intent',
        'amount' => (int) ($in['amount'] ?? 0),
        'currency' => 'eur',
        'status' => 'succeeded',
        'metadata' => ['invoice_id' => (string) ($in['invoice_id'] ?? '')],
    ]],
];
$payload = json_encode($event, JSON_UNESCAPED_SLASHES);
$secret = empty($in['bad_signature']) ? getenv('WEBHOOK_SECRET') : 'not-the-shared-secret';
$signature = sprintf('t=%d,v1=%s', $t, hash_hmac('sha256', $t . '.' . $payload, $secret));

$ch = curl_init(getenv('BILLING_WEBHOOK_URL'));
curl_setopt_array($ch, [
    CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Stripe-Signature: ' . $signature],
]);
$body = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);
file_put_contents('php://stderr', json_encode(['ts' => date(DATE_ATOM), 'service' => 'payment-mock', 'level' => 'info',
    'message' => 'webhook delivered', 'event_id' => $event['id'], 'invoice_id' => $in['invoice_id'] ?? null, 'status' => $code]) . "\n");
echo json_encode([
    'event' => ['id' => $event['id'], 'type' => $event['type'], 'payment_intent' => $event['data']['object']['id'], 'amount' => $event['data']['object']['amount']],
    'signature_header' => preg_replace('/v1=(.{12}).*/', 'v1=$1...', $signature),
    'webhook_status' => $code,
    'webhook_response' => json_decode((string) $body, true),
], JSON_UNESCAPED_SLASHES);
