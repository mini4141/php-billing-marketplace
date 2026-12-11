<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

/** php yii booking/consume [--drain] */
class BookingController extends Controller
{
    public bool $drain = false;

    public function options($actionID): array
    {
        return ['drain'];
    }

    public function actionConsume(): int
    {
        $n = Yii::$app->consumer->run($this->drain);
        $this->stdout("handled $n booking event(s)\n");

        return ExitCode::OK;
    }
}
