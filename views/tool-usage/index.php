<?php
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\helpers\ArrayHelper;
use app\models\User;
use app\models\Tool;
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var app\models\ToolUsageSearch $searchModel */
$this->title = 'Выдачи';
$toolsList = ArrayHelper::map(Tool::find()->orderBy('name')->all(), 'id', 'name');
$usersList = ArrayHelper::map(User::find()->orderBy('name')->all(), 'id', 'name');
?>
<div class="page-header">
    <h1>Выдачи инструмента</h1>
    <a class="btn" href="<?= Url::to(['/export/usages-xlsx']) ?>">📗 Excel</a>
    <a class="btn" href="<?= Url::to(['/export/usages-pdf']) ?>">📕 PDF</a>
</div>
<div class="card" style="padding:0;">
<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel'  => $searchModel,
    'tableOptions' => ['class' => 'data-table'],
    'layout' => "{items}\n{pager}",
    'columns' => [
        ['attribute' => 'id', 'options' => ['style' => 'width:60px']],
        [
            'attribute' => 'tool_id',
            'filter' => $toolsList,
            'format' => 'raw',
            'value' => fn($m) => $m->tool
                ? Html::a(Html::encode($m->tool->name), ['/tool/view', 'id' => $m->tool_id])
                : '—',
        ],
        [
            'attribute' => 'user_id',
            'filter' => $usersList,
            'value'  => fn($m) => $m->user?->name ?? '—',
            'visible' => !Yii::$app->user->identity->isWorker(),
        ],
        [
            'attribute' => 'issued_at',
            'format' => ['datetime'],
        ],
        [
            'attribute' => 'expected_return_at',
            'label'  => 'Срок возврата',
            'format' => 'raw',
            'value' => function ($m) {
                if (!$m->expected_return_at) return '—';
                $val = Yii::$app->formatter->asDatetime($m->expected_return_at);
                if ($m->isOverdue()) {
                    return $val . ' <span class="badge badge-danger">Просрочено</span>';
                }
                return $val;
            },
        ],
        [
            'attribute' => 'returned_at',
            'format' => 'raw',
            'value' => fn($m) => $m->returned_at
                ? Yii::$app->formatter->asDatetime($m->returned_at)
                : '<span class="badge badge-warning">В работе</span>',
        ],
        [
            'label' => 'Длит. (ч)',
            'value' => fn($m) => $m->getDurationHours() ?? '—',
        ],
        [
            'attribute' => 'open',
            'label'  => 'Открыта?',
            'filter' => [1 => 'Да', 0 => 'Нет'],
            'format' => 'raw',
            'value'  => fn($m) => $m->isOpen()
                ? '<span class="badge badge-warning">Да</span>'
                : '<span class="badge badge-success">Нет</span>',
        ],
        'notes:ntext',
    ],
]); ?>
</div>
