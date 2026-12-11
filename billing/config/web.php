<?php

$common = require __DIR__ . '/common.php';

return yii\helpers\ArrayHelper::merge($common, [
    'id' => 'billing',
    'name' => 'Billing',
    'defaultRoute' => 'invoice/index',
    'components' => [
        'request' => [
            'cookieValidationKey' => getenv('BILLING_COOKIE_KEY') ?: 'local-dev-only',
            'enableCsrfCookie' => false,
        ],
        'response' => ['formatters' => [yii\web\Response::FORMAT_JSON => ['class' => yii\web\JsonResponseFormatter::class, 'prettyPrint' => false]]],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
            'rules' => [
                '' => 'invoice/index',
                'GET invoices' => 'invoice/index',
                'GET invoices/<id:\d+>' => 'invoice/view',
                'GET invoices.json' => 'invoice/list',
                'POST webhook/payment' => 'webhook/payment',
                'GET healthz' => 'health/index',
                'GET metrics' => 'health/metrics',
            ],
        ],
    ],
]);
