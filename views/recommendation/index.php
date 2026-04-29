<?php
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;
use app\models\Recommendation;
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var app\models\RecommendationSearch $searchModel */
$this->title = 'Рекомендации';
$isAdminOrMaster = !Yii::$app->user->identity->isWorker();
$isAdmin = Yii::$app->user->identity->isAdmin();
?>
<div class="page-header">
    <h1>Рекомендации</h1>
    <div class="flex flex-gap">
        <a class="btn" href="<?= Url::to(['/export/recs-xlsx']) ?>">📗 Excel</a>
        <?php if ($isAdmin): ?>
            <?= Html::beginForm(['regenerate'], 'post', ['style' => 'display:inline']) ?>
            <?= Html::submitButton('🔄 Пересчитать', ['class' => 'btn btn-primary']) ?>
            <?= Html::endForm() ?>
        <?php endif; ?>
    </div>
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
            'label' => 'Инструмент',
            'format' => 'raw',
            'value' => fn($m) => $m->tool
                ? Html::a(Html::encode($m->tool->name), ['/tool/view', 'id' => $m->tool_id])
                : '—',
        ],
        'message',
        [
            'attribute' => 'severity',
            'format'  => 'raw',
            'filter'  => Recommendation::severityList(),
            'value'   => fn($m) => '<span class="badge ' . $m->getSeverityBadgeClass() . '">' . $m->getSeverityLabel() . '</span>',
        ],
        [
            'attribute' => 'is_resolved',
            'format' => 'raw',
            'filter' => [0 => 'Открыта', 1 => 'Решена'],
            'value'  => fn($m) => $m->is_resolved
                ? '<span class="badge badge-success">Решена</span>'
                : '<span class="badge badge-warning">Открыта</span>',
        ],
        ['attribute' => 'created_at', 'format' => 'datetime'],
        [
            'header' => 'Действия',
            'format' => 'raw',
            'visible' => $isAdminOrMaster,
            'value' => function ($m) {
                $out = '';
                if (!$m->is_resolved) {
                    $out .= Html::beginForm(['resolve', 'id' => $m->id], 'post', ['style' => 'display:inline']);
                    $out .= Html::submitButton('Решено', ['class' => 'btn btn-sm btn-success']);
                    $out .= Html::endForm() . ' ';
                }
                $out .= Html::beginForm(['delete', 'id' => $m->id], 'post', ['style' => 'display:inline']);
                $out .= Html::submitButton('×', ['class' => 'btn btn-sm btn-danger', 'data-confirm' => 'Удалить?']);
                $out .= Html::endForm();
                return $out;
            },
        ],
    ],
]); ?>
</div>
