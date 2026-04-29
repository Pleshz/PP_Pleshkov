<?php
/** @var yii\web\View $this */
/** @var string $name */
/** @var string $message */
use yii\helpers\Html;
$this->title = $name;
?>
<div class="page-header"><h1><?= Html::encode($this->title) ?></h1></div>
<div class="card">
    <div class="alert alert-danger"><?= nl2br(Html::encode($message)) ?></div>
    <a class="btn btn-primary" href="<?= yii\helpers\Url::to(['/site/index']) ?>">← На дашборд</a>
</div>
