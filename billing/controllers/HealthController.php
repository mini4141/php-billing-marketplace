<?php

namespace app\controllers;

use app\models\Invoice;
use Yii;
use yii\web\Controller;
use yii\web\Response;

class HealthController extends Controller
{
    public function actionIndex(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return ['status' => 'ok', 'service' => 'billing'];
    }

    /** Prometheus text: invoices and amounts by status. */
    public function actionMetrics(): string
    {
        $rows = Invoice::find()->select(['status', 'n' => 'COUNT(*)', 'cents' => 'SUM(amount)'])->groupBy('status')->asArray()->all();
        $out = ["# TYPE billing_invoices gauge"];
        foreach ($rows as $r) {
            $out[] = sprintf('billing_invoices{status="%s"} %d', $r['status'], $r['n']);
        }
        $out[] = '# TYPE billing_invoiced_cents gauge';
        foreach ($rows as $r) {
            $out[] = sprintf('billing_invoiced_cents{status="%s"} %d', $r['status'], $r['cents']);
        }
        Yii::$app->response->format = Response::FORMAT_RAW;
        Yii::$app->response->headers->set('Content-Type', 'text/plain; version=0.0.4');

        return implode("\n", $out) . "\n";
    }
}
