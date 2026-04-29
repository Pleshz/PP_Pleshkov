<?php
/** @var yii\web\View $this */
/** @var app\models\Tool $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use app\models\Tool;
use app\models\ToolCategory;
use app\models\Workshop;

$user = Yii::$app->user->identity;
$masterLocked = $user->isMaster();
?>
<div class="card">
    <?php $form = ActiveForm::begin(['fieldConfig' => ['template' => "{label}\n{input}\n{error}"]]); ?>
    <div class="grid-2">
        <?= $form->field($model, 'name') ?>
        <?= $form->field($model, 'code') ?>
        <?= $form->field($model, 'category_id')->dropDownList(ToolCategory::listAll(), ['prompt' => '—']) ?>
        <?php if ($masterLocked): ?>
            <div class="form-group">
                <label>Цех</label>
                <input type="text" class="form-control" value="<?= Html::encode($user->workshop?->name ?? '—') ?>" disabled>
                <div class="help-block muted" style="color:var(--c-text-muted);">Мастер добавляет инструмент только в свой цех.</div>
            </div>
        <?php else: ?>
            <?= $form->field($model, 'workshop_id')->dropDownList(Workshop::listAll(), ['prompt' => '—']) ?>
        <?php endif; ?>
        <?= $form->field($model, 'status')->dropDownList(Tool::statusList()) ?>
    </div>
    <div class="flex flex-gap mt-10">
        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-primary']) ?>
        <a class="btn" href="<?= yii\helpers\Url::to(['/tool/index']) ?>">Отмена</a>
    </div>
    <?php ActiveForm::end(); ?>
</div>
