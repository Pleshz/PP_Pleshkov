<?php
/** @var yii\web\View $this */
/** @var app\models\ToolSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use app\models\Tool;
use app\models\ToolCategory;
use app\models\Workshop;

$user = Yii::$app->user->identity;
$isWorker = $user->isWorker();
$this->title = $isWorker ? 'Доступный инструмент' : 'Инструмент';

$columns = [
    ['attribute' => 'id', 'options' => ['style' => 'width:60px']],
    [
        'attribute' => 'name',
        'format'    => 'raw',
        'value' => fn($m) => Html::a(Html::encode($m->name), ['view', 'id' => $m->id]),
    ],
    'code',
    [
        'attribute' => 'category_id',
        'value'  => fn($m) => $m->category?->name ?? '—',
        'filter' => ToolCategory::listAll(),
    ],
];

if (!$isWorker) {
    $columns[] = [
        'attribute' => 'workshop_id',
        'value'  => fn($m) => $m->workshop?->name ?? '—',
        'filter' => Workshop::listAll(),
    ];
    $columns[] = [
        'attribute' => 'status',
        'format' => 'raw',
        'filter' => Tool::statusList(),
        'value'  => fn($m) => '<span class="badge '. $m->getStatusBadgeClass() .'">' . Html::encode($m->getStatusLabel()) . '</span>',
    ];
}

$columns[] = [
    'header' => 'Действия',
    'format' => 'raw',
    'value'  => fn($m) => Html::a('Открыть', ['view', 'id' => $m->id], ['class' => 'btn btn-sm btn-primary']),
    'options' => ['style' => 'width:120px'],
];
?>

<div class="page-header">
    <h1><?= Html::encode($this->title) ?></h1>
    <div class="flex flex-gap">
        <?php if (!$isWorker): ?>
            <a class="btn" href="<?= Url::to(['/export/tools-xlsx']) ?>">📗 Excel</a>
            <a class="btn" href="<?= Url::to(['/export/tools-pdf']) ?>">📕 PDF</a>
            <a class="btn btn-primary" href="<?= Url::to(['/tool/create']) ?>">+ Добавить</a>
        <?php else: ?>
            <a class="btn" href="<?= Url::to(['/site/my-tools']) ?>">🧰 Мои инструменты</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($isWorker): ?>
    <div class="muted" style="margin-bottom: 12px;">
        Здесь показаны только доступные для выдачи инструменты. За оформлением выдачи обратитесь к мастеру.
    </div>
<?php endif; ?>

<div class="card" style="padding:0;">
<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel'  => $searchModel,
    'tableOptions' => ['class' => 'data-table'],
    'layout' => "{items}\n{pager}",
    'options' => ['class' => 'table-wrap'],
    'columns' => $columns,
]); ?>
</div>
