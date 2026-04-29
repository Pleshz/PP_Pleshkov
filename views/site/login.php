<?php
/** @var yii\web\View $this */
/** @var app\models\LoginForm $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Url;
use yii\helpers\Html;

$this->title = 'Вход — ПЗМШ';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-brand">
            <img class="logo" src="<?= Url::to('@web/img/logo2.png') ?>" alt="">
        </div>
        <h1>Вход в систему</h1>
        <div class="sub">Введите учётные данные для доступа</div>

        <?php $form = ActiveForm::begin(['id' => 'login-form', 'fieldConfig' => ['template' => "{label}\n{input}\n{error}"]]); ?>
            <?= $form->field($model, 'email')->textInput(['autofocus' => true, 'placeholder' => 'name@pzmsh.ru']) ?>
            <?= $form->field($model, 'password')->passwordInput(['placeholder' => '••••••••']) ?>
            <?= $form->field($model, 'rememberMe')->checkbox() ?>
            <div style="margin-top:18px;">
                <?= Html::submitButton('Войти', ['class' => 'btn btn-primary', 'style' => 'width:100%; justify-content:center;']) ?>
            </div>
        <?php ActiveForm::end(); ?>

        <div class="muted mt-20" style="font-size:12px; text-align:center;">
            Демо: <b>admin@pzmsh.ru</b> / <b>password123</b><br>
            Демо: <b>master1@pzmsh.ru</b> / <b>password123</b><br>
            Демо: <b>worker1@pzmsh.ru</b> / <b>password123</b>
        </div>
    </div>
</div>
