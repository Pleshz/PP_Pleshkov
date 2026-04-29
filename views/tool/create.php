<?php
/** @var yii\web\View $this */
/** @var app\models\Tool $model */
$this->title = 'Новый инструмент';
?>
<div class="page-header"><h1>Новый инструмент</h1></div>
<?= $this->render('_form', ['model' => $model]) ?>
