<?php
use yii\helpers\Html;
/** @var app\models\ToolUsage[] $usages */
?>
<style>
    body { font-family: dejavusans, sans-serif; color: #0f172a; font-size: 9pt; }
    h1 { font-size: 16pt; margin: 0 0 4pt; color: #1e40af; }
    .sub { color: #64748b; font-size: 9pt; margin-bottom: 12pt; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #1e40af; color: #fff; padding: 5pt; font-size: 8pt; text-align: left; }
    td { padding: 5pt; border-bottom: 1pt solid #e4e7ec; font-size: 8pt; }
    tr:nth-child(even) td { background: #f8fafc; }
</style>
<h1>ПЗМШ — Журнал выдач инструмента</h1>
<div class="sub">Отчёт сформирован: <?= date('d.m.Y H:i') ?>. Записей: <?= count($usages) ?>.</div>
<table>
    <thead>
    <tr>
        <th>ID</th><th>Инструмент</th><th>Код</th><th>Работник</th>
        <th>Выдан</th><th>Срок</th><th>Возвращён</th><th>Длит. (ч)</th><th>Примечание</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($usages as $u): ?>
        <tr>
            <td><?= $u->id ?></td>
            <td><?= Html::encode($u->tool?->name ?? '—') ?></td>
            <td><?= Html::encode($u->tool?->code ?? '—') ?></td>
            <td><?= Html::encode($u->user?->name ?? '—') ?></td>
            <td><?= Html::encode($u->issued_at) ?></td>
            <td><?= Html::encode($u->expected_return_at ?? '—') ?></td>
            <td><?= Html::encode($u->returned_at ?? '—') ?></td>
            <td><?= $u->getDurationHours() ?? '—' ?></td>
            <td><?= Html::encode(mb_substr($u->notes ?? '', 0, 80)) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
