<?php

namespace app\components;

use yii\base\Component;

/**
 * Stripe-style webhook signatures: header "t=<unix>,v1=<hex HMAC-SHA256 of "<t>.<payload>">".
 * The timestamp tolerance blocks replays of old events.
 */
class WebhookSignature extends Component
{
    public string $secret = '';
    public int $tolerance = 300;

    public function sign(string $payload, ?int $timestamp = null): string
    {
        $t = $timestamp ?? time();

        return sprintf('t=%d,v1=%s', $t, hash_hmac('sha256', $t . '.' . $payload, $this->secret));
    }

    public function verify(string $payload, string $header, ?int $now = null): bool
    {
        $parts = [];
        foreach (explode(',', $header) as $kv) {
            [$k, $v] = array_pad(explode('=', trim($kv), 2), 2, '');
            $parts[$k][] = $v;
        }
        $t = (int) ($parts['t'][0] ?? 0);
        if ($t === 0 || abs(($now ?? time()) - $t) > $this->tolerance) {
            return false;
        }
        $expected = hash_hmac('sha256', $t . '.' . $payload, $this->secret);
        foreach ($parts['v1'] ?? [] as $candidate) {
            if (hash_equals($expected, $candidate)) {
                return true;
            }
        }

        return false;
    }
}
