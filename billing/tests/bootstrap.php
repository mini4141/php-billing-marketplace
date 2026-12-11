<?php

define('YII_ENV', 'test');
define('YII_DEBUG', true);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

// The console app gives the tests every component (db, consumer, signature, clickhouse) without a web request.
new yii\console\Application(require __DIR__ . '/../config/console.php');
