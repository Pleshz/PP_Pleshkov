<?php
/** @var yii\web\View $this */
/** @var app\models\UserSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use app\models\User;

$user = Yii::$app->user->identity;
$isAdmin = $user->isAdmin();
$this->title = $isAdmin ? 'Пользователи' : 'Сотрудники цеха';

$columns = [
    ['attribute' => 'id', 'options' => ['style' => 'width:60px']],
    [
        'attribute' => 'name',
        'format' => 'raw',
        'value' => fn($m) => Html::a(Html::encode($m->name), ['update', 'id' => $m->id]),
    ],
    'email',
    [
        'attribute' => 'role',
        'format' => 'raw',
        'filter' => $searchModel->roleList(),
        'value' => fn($m) => '<span class="badge badge-info">' . Html::encode($m->getRoleLabel()) . '</span>',
    ],
    [
        'attribute' => 'workshop_id',
        'value' => fn($m) => $m->workshop?->name ?? '—',
        'filter' => $searchModel->workshopList(),
        'visible' => $isAdmin, // только админы видят
    ],
];

$columns[] = [
    'header' => 'Действия',
    'format' => 'raw',
    'value' => fn($m) =>
        Html::a('Изменить', ['update', 'id' => $m->id], ['class' => 'btn btn-sm']) . ' ' .
        Html::beginForm(['delete', 'id' => $m->id], 'post', ['style' => 'display:inline']) .
        Html::submitButton('Удалить', ['class' => 'btn btn-sm btn-danger', 'data-confirm' => 'Удалить?']) .
        Html::endForm(),
    'options' => ['style' => 'width:140px'],
];
?>

<div class="page-header">
    <h1><?= Html::encode($this->title) ?></h1>
    <div class="flex flex-gap">
        <?php if ($isAdmin): ?>
            <a class="btn btn-primary" href="<?= Url::to(['create']) ?>">+ Добавить</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!$isAdmin): ?>
    <div class="muted" style="margin-bottom: 12px;">
        Здесь показаны только сотрудники вашего цеха.
    </div>
<?php endif; ?>

<div class="card" style="padding:0;">
<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'tableOptions' => ['class' => 'data-table'],
    'layout' => "{items}\n{pager}",
    'options' => ['class' => 'table-wrap'],
    'columns' => $columns,
]); ?>
</div>