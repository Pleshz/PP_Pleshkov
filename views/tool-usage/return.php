<?php
use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;
?>

<div class="tool-usage-return">
    <h1><?= Html::encode($this->title) ?> <?= Html::encode($model->tool->name) ?></h1>
    
    <p><strong>Выдан:</strong> <?= Yii::$app->formatter->asDatetime($model->issued_at) ?></p>
    <?php if ($model->expected_return_at): ?>
        <p><strong>Срок:</strong> <?= Yii::$app->formatter->asDatetime($model->expected_return_at) ?>
        <?= $model->isOverdue() ? '<span class="text-danger">(просрочен!)</span>' : '' ?></p>
    <?php endif; ?>
    
    <?php $form = ActiveForm::begin(['action' => ['return', 'id' => $model->id]]); ?>
        <div class="alert alert-info">
            Подтвердите возврат инструмента <?= Html::encode($model->tool->name) ?>
        </div>
        <?= Html::submitButton('Вернуть инструмент', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Отмена', ['index'], ['class' => 'btn btn-secondary']) ?>
    <?php ActiveForm::end(); ?>
</div>