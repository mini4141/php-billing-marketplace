<?php

namespace app\components;

use yii\helpers\Json;
use yii\log\Logger;
use yii\log\Target;

/** One JSON object per log line on stderr, so the container runtime (and kubectl logs) can parse them. */
class JsonLogTarget extends Target
{
    public function export(): void
    {
        $out = fopen('php://stderr', 'wb');
        foreach ($this->messages as [$text, $level, $category, $timestamp]) {
            $line = [
                'ts' => date(DATE_ATOM, (int) $timestamp),
                'level' => Logger::getLevelName($level),
                'service' => 'billing',
                'category' => $category,
            ];
            $line += is_array($text) ? $text : ['message' => $text instanceof \Throwable ? (string) $text : (string) $text];
            fwrite($out, Json::encode($line) . "\n");
        }
        fclose($out);
    }
}
