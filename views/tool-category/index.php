<?php
/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'Категории инструмента';
$isAdmin = Yii::$app->user->identity->isAdmin();
?>
<div class="page-header">
    <h1>Категории</h1>
    <?php if ($isAdmin): ?>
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
        'description:ntext',
        [
            'header' => 'Действия',
            'format' => 'raw',
            'visible' => $isAdmin,
            'value' => fn($m) =>
                Html::a('Изменить', ['update', 'id' => $m->id], ['class' => 'btn btn-sm']) . ' ' .
                Html::beginForm(['delete', 'id' => $m->id], 'post', ['style' => 'display:inline']) .
                Html::submitButton('Удалить', ['class' => 'btn btn-sm btn-danger', 'data-confirm' => 'Удалить?']) .
                Html::endForm(),
        ],
    ],
]); ?>
</div>
