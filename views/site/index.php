<?php
/** @var yii\web\View $this */
/** @var array $stats */
/** @var array $byStatus */
/** @var array $byWorkshop */
/** @var array $topUsers */
/** @var app\models\Recommendation[] $recentRecs */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Главная';
$user = Yii::$app->user->identity;
$showWorkshopChart = $user->isAdmin() && !empty($byWorkshop);

$statCards = [
    ['label' => 'Всего инструмента', 'value' => $stats['tools_total'],       'icon' => '🛠', 'color' => 'blue'],
    ['label' => 'Доступно',          'value' => $stats['tools_available'],   'icon' => '✓', 'color' => 'green'],
    ['label' => 'Выдано',            'value' => $stats['tools_issued'],      'icon' => '📤', 'color' => 'amber'],
    ['label' => 'На обслуживании',   'value' => $stats['tools_maintenance'], 'icon' => '🔧', 'color' => 'cyan'],
    ['label' => 'Списано',           'value' => $stats['tools_retired'],     'icon' => '🗑', 'color' => 'purple'],
    ['label' => 'Открытых выдач',    'value' => $stats['open_usages'],       'icon' => '📋', 'color' => 'amber'],
    ['label' => 'Сотрудники',        'value' => $stats['users_total'],       'icon' => '👥', 'color' => 'blue'],
    ['label' => 'Высокий приоритет', 'value' => $stats['recs_high'],         'icon' => '⚠️', 'color' => 'red'],
];
?>

<div class="stats-grid">
    <?php foreach ($statCards as $c): ?>
        <div class="stat">
            <div class="stat-icon <?= $c['color'] ?>"><?= $c['icon'] ?></div>
            <div>
                <div class="stat-value"><?= Html::encode($c['value']) ?></div>
                <div class="stat-label"><?= Html::encode($c['label']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="<?= $showWorkshopChart ? 'grid-2' : '' ?>">
    <div class="card">
        <div class="card-header"><h3 class="card-title">Инструмент по статусу</h3></div>
        <div class="chart-box"><canvas id="chartStatus"></canvas></div>
    </div>
    <?php if ($showWorkshopChart): ?>
    <div class="card">
        <div class="card-header"><h3 class="card-title">Распределение по цехам</h3></div>
        <div class="chart-box"><canvas id="chartWorkshop"></canvas></div>
    </div>
    <?php endif; ?>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Топ сотрудников по выдачам</h3>
        </div>
        <?php if (!$topUsers): ?>
            <div class="muted">Нет данных.</div>
        <?php else: ?>
            <div class="chart-box"><canvas id="chartUsers"></canvas></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Актуальные рекомендации</h3>
            <a class="btn btn-sm" href="<?= Url::to(['/recommendation/index']) ?>">Все →</a>
        </div>
        <?php if (!$recentRecs): ?>
            <div class="muted">Открытых рекомендаций нет.</div>
        <?php else: foreach ($recentRecs as $r): ?>
            <div class="rec-item sev-<?= $r->severity ?>">
                <div class="rec-body">
                    <div><b><?= Html::encode($r->tool?->name ?? '—') ?></b> — <?= Html::encode($r->message) ?></div>
                    <div class="rec-meta">
                        <span class="badge <?= $r->getSeverityBadgeClass() ?>"><?= $r->getSeverityLabel() ?></span>
                        • <?= Yii::$app->formatter->asDatetime($r->created_at) ?>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<?php
$statusJson    = json_encode($byStatus, JSON_UNESCAPED_UNICODE);
$workshopNames = json_encode(array_column($byWorkshop, 'name'), JSON_UNESCAPED_UNICODE);
$workshopVals  = json_encode(array_map('intval', array_column($byWorkshop, 'cnt')));
$userNames     = json_encode(array_column($topUsers, 'name'), JSON_UNESCAPED_UNICODE);
$userVals      = json_encode(array_map('intval', array_column($topUsers, 'cnt')));
$showWorkshopJs = $showWorkshopChart ? 'true' : 'false';
$js = <<<JS
const palette = ['#1e40af','#16a34a','#d97706','#0891b2','#7c3aed','#dc2626'];

new Chart(document.getElementById('chartStatus'), {
    type: 'doughnut',
    data: {
        labels: Object.keys($statusJson),
        datasets: [{ data: Object.values($statusJson), backgroundColor: palette, borderWidth: 0 }]
    },
    options: { plugins: { legend: { position: 'bottom' } }, maintainAspectRatio: false }
});

if ($showWorkshopJs) {
    new Chart(document.getElementById('chartWorkshop'), {
        type: 'bar',
        data: {
            labels: $workshopNames,
            datasets: [{ label: 'Инструментов', data: $workshopVals, backgroundColor: '#1e40af', borderRadius: 6 }]
        },
        options: { plugins: { legend: { display: false } }, maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
    });
}

const uEl = document.getElementById('chartUsers');
if (uEl) new Chart(uEl, {
    type: 'bar',
    data: {
        labels: $userNames,
        datasets: [{ label: 'Выдач', data: $userVals, backgroundColor: '#ea580c', borderRadius: 6 }]
    },
    options: { indexAxis: 'y', plugins: { legend: { display: false } }, maintainAspectRatio: false,
        scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
JS;
$this->registerJs($js);
