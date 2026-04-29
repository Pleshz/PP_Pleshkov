<?php
use yii\grid\GridView;
use yii\helpers\Html;
/** @var yii\data\ActiveDataProvider $dataProvider */
$this->title = 'Обслуживание';
?>
<div class="page-header"><h1>История обслуживания</h1></div>
<div class="card" style="padding:0;">
<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'tableOptions' => ['class' => 'data-table'],
    'layout' => "{items}\n{pager}",
    'columns' => [
        ['attribute' => 'id', 'options' => ['style' => 'width:60px']],
        [
            'label' => 'Инструмент',
            'format' => 'raw',
            'value' => fn($m) => $m->tool ? Html::a(Html::encode($m->tool->name), ['/tool/view', 'id' => $m->tool_id]) : '—',
        ],
        [
            'attribute' => 'type',
            'format' => 'raw',
            'value' => fn($m) => '<span class="badge badge-info">' . Html::encode($m->getTypeLabel()) . '</span>',
            'filter' => \app\models\ToolMaintenance::typeList(),
        ],
        'description:ntext',
        ['attribute' => 'performed_at', 'format' => 'datetime'],
    ],
]); ?>
</div>
