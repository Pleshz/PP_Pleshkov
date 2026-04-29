<?php $this->title = 'Цех: ' . $model->name; ?>
<div class="page-header"><h1>Цех — <?= yii\helpers\Html::encode($model->name) ?></h1></div>
<?= $this->render('_form', ['model' => $model]) ?>
