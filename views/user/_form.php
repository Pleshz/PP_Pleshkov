<?php
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use app\models\User;
use app\models\Workshop;
/** @var app\models\User $model */
?>
<div class="card">
    <?php $form = ActiveForm::begin(['fieldConfig' => ['template' => "{label}\n{input}\n{error}"]]); ?>
    <div class="grid-2">
        <?= $form->field($model, 'name') ?>
        <?= $form->field($model, 'email') ?>
        <?= $form->field($model, 'role')->dropDownList(User::roleList()) ?>
        <?= $form->field($model, 'workshop_id')->dropDownList(Workshop::listAll(), ['prompt' => '—']) ?>
        <?= $form->field($model, 'password')->passwordInput()
            ->hint($model->isNewRecord ? 'Обязательно' : 'Оставьте пустым, чтобы не менять') ?>
        <?= $form->field($model, 'password_repeat')->passwordInput() ?>
    </div>
    <div class="flex flex-gap mt-10">
        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-primary']) ?>
        <a class="btn" href="<?= yii\helpers\Url::to(['index']) ?>">Отмена</a>
    </div>
    <?php ActiveForm::end(); ?>
</div>
