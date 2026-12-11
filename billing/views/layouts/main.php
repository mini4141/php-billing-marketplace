<?php
/** @var yii\web\View $this */
/** @var string $content */

use yii\helpers\Html;

$this->beginPage();
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= Html::encode($this->title) ?> · Billing</title>
<style>
body{font:15px system-ui;margin:0;color:#1f2328;background:#f6f8fa}
header{background:#24292f;color:#fff;padding:12px 28px;font-weight:600}
main{padding:20px 28px} table{border-collapse:collapse;background:#fff;width:100%}
td,th{border:1px solid #d0d7de;padding:6px 10px;text-align:left} th{background:#eaeef2}
.paid{color:#1a7f37;font-weight:600} .open{color:#9a6700;font-weight:600}
.cards{display:flex;gap:16px;margin-bottom:16px} .card{background:#fff;border:1px solid #d0d7de;padding:10px 16px;border-radius:6px}
</style>
<?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>
<header>Billing (Yii2) · partner admin</header>
<main><?= $content ?></main>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage();
