<?php
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;
/** @var yii\data\ActiveDataProvider $dataProvider */
$this->title = 'Цеха';
?>
<div class="page-header">
    <h1>Цеха</h1>
    <?php if (Yii::$app->user->identity->isAdmin()): ?>
        <a class="btn btn-primary" href="<?= Url::to(['create']) ?>">+ Добавить</a>
    <?php endif; ?>
</div>
<div class="card" style="padding:0;">
<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'tableOptions' => ['class' => 'data-table'],
    'layout' => "{items}\n{pager}",
    'columns' => [
        ['attribute' => 'id', 'options' => ['style' => 'width:60px']],
        'name',
        'location',
        [
            'header' => 'Действия',
            'format' => 'raw',
            'visible' => Yii::$app->user->identity->isAdmin(),
            'value' => fn($m) =>
                Html::a('Изменить', ['update', 'id' => $m->id], ['class' => 'btn btn-sm']) . ' ' .
                Html::beginForm(['delete', 'id' => $m->id], 'post', ['style' => 'display:inline']) .
                Html::submitButton('Удалить', ['class' => 'btn btn-sm btn-danger', 'data-confirm' => 'Удалить?']) .
                Html::endForm(),
        ],
    ],
]); ?>
</div>
