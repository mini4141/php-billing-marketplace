<?php

$common = require __DIR__ . '/common.php';

return yii\helpers\ArrayHelper::merge($common, [
    'id' => 'billing-console',
    'controllerNamespace' => 'app\commands',
    'controllerMap' => [
        'migrate' => ['class' => yii\console\controllers\MigrateController::class, 'migrationPath' => '@app/migrations', 'interactive' => false],
    ],
]);
