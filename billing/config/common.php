<?php

/** Components shared by the web app, the console app and the tests. All settings come from the environment. */
$env = static fn (string $name, string $default = ''): string => getenv($name) !== false ? (string) getenv($name) : $default;

return [
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => ['@app' => dirname(__DIR__)],
    'components' => [
        'db' => [
            'class' => yii\db\Connection::class,
            'dsn' => sprintf('mysql:host=%s;port=%s;dbname=%s', $env('DB_HOST', 'mysql'), $env('DB_PORT', '3306'), $env('DB_NAME', 'billing')),
            'username' => $env('DB_USER', 'billing'),
            'password' => $env('DB_PASSWORD', 'billing'),
            'charset' => 'utf8mb4',
            'attributes' => $env('DB_SSL', 'false') === 'true' ? [PDO::MYSQL_ATTR_SSL_CA => '/etc/ssl/certs/ca-certificates.crt'] : [],
        ],
        'log' => [
            'flushInterval' => 1,
            'targets' => [[
                'class' => app\components\JsonLogTarget::class,
                'levels' => ['error', 'warning', 'info'],
                'categories' => ['app\*', 'yii\db\Exception', 'yii\web\HttpException:5*', 'yii\base\ErrorException*'],
                'exportInterval' => 1,
                'logVars' => [],
            ]],
        ],
        'clickhouse' => [
            'class' => app\components\ClickHouse::class,
            'url' => $env('CLICKHOUSE_URL', 'http://clickhouse:8123'),
            'user' => $env('CLICKHOUSE_USER', 'report'),
            'password' => $env('CLICKHOUSE_PASSWORD', 'report'),
        ],
        'signature' => [
            'class' => app\components\WebhookSignature::class,
            'secret' => $env('WEBHOOK_SECRET', 'whsec_local_dev_only'),
        ],
        'consumer' => [
            'class' => app\components\BookingConsumer::class,
            'url' => $env('RABBITMQ_URL', 'amqp://guest:guest@rabbitmq:5672/'),
        ],
        'payments' => ['class' => app\components\PaymentService::class],
    ],
];
