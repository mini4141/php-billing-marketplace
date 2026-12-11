<?php
/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $provider */
/** @var array $totals */

use app\models\Invoice;
use yii\helpers\Html;

$this->title = 'Invoices';
$money = static fn ($cents) => number_format($cents / 100, 2) . ' EUR';
$columns = ['id', 'booking_id', 'listing_id', 'guest', 'amount', 'status', 'payment_id', 'created_at', 'paid_at'];
?>
<h2>Invoices from booking events</h2>
<div class="cards">
<?php foreach ([Invoice::STATUS_OPEN, Invoice::STATUS_PAID] as $s): ?>
  <div class="card"><b class="<?= $s ?>"><?= ucfirst($s) ?></b>: <?= (int) ($totals[$s]['n'] ?? 0) ?> invoices, <?= $money((int) ($totals[$s]['cents'] ?? 0)) ?></div>
<?php endforeach; ?>
</div>
<table>
  <tr><?php foreach ($columns as $c): ?><th><?= Html::encode((new Invoice())->getAttributeLabel($c)) ?></th><?php endforeach; ?></tr>
<?php foreach ($provider->getModels() as $m): /** @var Invoice $m */ ?>
  <tr>
    <td><?= $m->id ?></td><td><?= $m->booking_id ?></td><td><?= $m->listing_id ?></td><td><?= Html::encode($m->guest) ?></td>
    <td><?= $money($m->amount) ?></td><td class="<?= $m->status ?>"><?= $m->status ?></td>
    <td><?= Html::encode((string) $m->payment_id) ?></td><td><?= $m->created_at ?></td><td><?= $m->paid_at ?></td>
  </tr>
<?php endforeach; ?>
</table>
