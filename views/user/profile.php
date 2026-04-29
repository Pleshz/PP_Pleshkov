<?php
use yii\helpers\Html;
/** @var app\models\User $model */
$this->title = 'Мой профиль';
?>
<div class="page-header"><h1>Профиль</h1></div>
<div class="card">
    <table class="data-table">
        <tbody>
            <tr><th>ФИО</th><td><?= Html::encode($model->name) ?></td></tr>
            <tr><th>Email</th><td><?= Html::encode($model->email) ?></td></tr>
            <tr><th>Роль</th><td><span class="badge badge-info"><?= $model->getRoleLabel() ?></span></td></tr>
            <tr><th>Цех</th><td><?= Html::encode($model->workshop?->name ?? '—') ?></td></tr>
            <tr><th>Создан</th><td><?= Yii::$app->formatter->asDatetime($model->created_at) ?></td></tr>
        </tbody>
    </table>
</div>
