<?php
use yii\helpers\Html;
/** @var app\models\Tool[] $tools */
?>
<style>
    body { font-family: dejavusans, sans-serif; color: #0f172a; font-size: 10pt; }
    h1 { font-size: 16pt; margin: 0 0 4pt; color: #1e40af; }
    .sub { color: #64748b; font-size: 9pt; margin-bottom: 12pt; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #1e40af; color: #fff; padding: 6pt; font-size: 9pt; text-align: left; }
    td { padding: 6pt; border-bottom: 1pt solid #e4e7ec; font-size: 9pt; }
    tr:nth-child(even) td { background: #f8fafc; }
    .badge { padding: 2pt 6pt; border-radius: 6pt; font-size: 8pt; }
</style>
<h1>ПЗМШ — Реестр инструмента</h1>
<div class="sub">Отчёт сформирован: <?= date('d.m.Y H:i') ?>. Всего: <?= count($tools) ?> позиций.</div>
<table>
    <thead>
        <tr>
            <th>ID</th><th>Название</th><th>Инв. номер</th>
            <th>Категория</th><th>Цех</th><th>Статус</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($tools as $t): ?>
        <tr>
            <td><?= $t->id ?></td>
            <td><?= Html::encode($t->name) ?></td>
            <td><?= Html::encode($t->code) ?></td>
            <td><?= Html::encode($t->category?->name ?? '—') ?></td>
            <td><?= Html::encode($t->workshop?->name ?? '—') ?></td>
            <td><?= Html::encode($t->getStatusLabel()) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
