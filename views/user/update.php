<?php $this->title = 'Пользователь: ' . $model->name; ?>
<div class="page-header"><h1>Пользователь — <?= yii\helpers\Html::encode($model->name) ?></h1></div>
<?= $this->render('_form', ['model' => $model]) ?>
