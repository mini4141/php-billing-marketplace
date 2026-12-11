<?php

namespace app\tests\unit;

use app\components\WebhookSignature;
use PHPUnit\Framework\TestCase;

final class WebhookSignatureTest extends TestCase
{
    public function testSignedPayloadVerifiesAndTamperedPayloadIsRefused(): void
    {
        $sig = new WebhookSignature(['secret' => 'whsec_test']);
        $payload = '{"id":"evt_1","type":"payment_intent.succeeded"}';
        $header = $sig->sign($payload);

        self::assertTrue($sig->verify($payload, $header));
        self::assertFalse($sig->verify(str_replace('evt_1', 'evt_2', $payload), $header));
        self::assertFalse((new WebhookSignature(['secret' => 'other']))->verify($payload, $header));
    }
}
