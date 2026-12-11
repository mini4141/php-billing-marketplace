<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;

/** POST /webhook/payment: the payment provider's signed callback. */
class WebhookController extends Controller
{
    public $enableCsrfValidation = false;

    public function actionPayment(): array
    {
        $request = Yii::$app->request;
        [$status, $body] = Yii::$app->payments->handleWebhook($request->getRawBody(), (string) $request->headers->get('Stripe-Signature'));
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->response->statusCode = $status;

        return $body;
    }
}
