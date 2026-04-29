<?php
$this->title = 'Редактирование: ' . $model->name;
?>
<div class="page-header"><h1>Редактирование — <?= yii\helpers\Html::encode($model->name) ?></h1></div>
<?= $this->render('_form', ['model' => $model]) ?>
