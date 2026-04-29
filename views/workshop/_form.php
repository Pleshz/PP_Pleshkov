<?php
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
?>
<div class="card">
    <?php $form = ActiveForm::begin(['fieldConfig' => ['template' => "{label}\n{input}\n{error}"]]); ?>
    <?= $form->field($model, 'name') ?>
    <?= $form->field($model, 'location') ?>
    <div class="flex flex-gap mt-10">
        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-primary']) ?>
        <a class="btn" href="<?= yii\helpers\Url::to(['index']) ?>">Отмена</a>
    </div>
    <?php ActiveForm::end(); ?>
</div>
