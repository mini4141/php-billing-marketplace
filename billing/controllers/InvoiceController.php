<?php

namespace app\controllers;

use app\models\Invoice;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/** Partner admin pages: the invoice list (HTML) and a JSON view for scripts. */
class InvoiceController extends Controller
{
    public function actionIndex(): string
    {
        $provider = new ActiveDataProvider([
            'query' => Invoice::find()->orderBy(['id' => SORT_DESC]),
            'pagination' => ['pageSize' => 15],
        ]);
        $totals = Invoice::find()->select(['status', 'n' => 'COUNT(*)', 'cents' => 'SUM(amount)'])->groupBy('status')->indexBy('status')->asArray()->all();

        return $this->render('index', ['provider' => $provider, 'totals' => $totals]);
    }

    public function actionView(int $id): Response
    {
        $invoice = Invoice::findOne($id) ?? throw new NotFoundHttpException("invoice $id not found");

        return $this->asJson($invoice->toArray());
    }

    public function actionList(int $booking_id = 0): Response
    {
        $q = Invoice::find()->orderBy(['id' => SORT_DESC])->limit(20);
        if ($booking_id > 0) {
            $q->andWhere(['booking_id' => $booking_id]);
        }

        return $this->asJson(['items' => $q->asArray()->all()]);
    }
}
