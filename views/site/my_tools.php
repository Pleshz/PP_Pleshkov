<?php
/** @var yii\web\View $this */
/** @var app\models\ToolUsage[] $openUsages */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Мои инструменты';
$user = Yii::$app->user->identity;
?>

<div class="page-header">
    <div>
        <h1>Мои инструменты</h1>
        <div class="muted">Здравствуйте, <?= Html::encode($user->name) ?>. Здесь — инструменты, выданные лично вам.</div>
    </div>
    <div class="flex flex-gap">
        <a class="btn" href="<?= Url::to(['/site/my-history']) ?>">🕘 История пользования</a>
        <a class="btn btn-primary" href="<?= Url::to(['/tool/index']) ?>">🛠 Доступный инструмент</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Сейчас на руках (<?= count($openUsages) ?>)</h3>
    </div>

    <?php if (!$openUsages): ?>
        <div class="muted" style="padding: 12px;">Сейчас на вас не выдано ни одного инструмента.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Инструмент</th>
                        <th>Инв. номер</th>
                        <th>Категория</th>
                        <th>Выдан</th>
                        <th>Срок возврата</th>
                        <th>Статус срока</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($openUsages as $u): ?>
                    <?php
                        $tool = $u->tool;
                        $expected = $u->expected_return_at;
                        $overdue  = $u->isOverdue();
                        $soon     = false;
                        if (!$overdue && $expected) {
                            $soon = (strtotime($expected) - time()) < 86400; // меньше суток
                        }
                    ?>
                    <tr>
                        <td><b><?= Html::encode($tool?->name ?? '—') ?></b></td>
                        <td><?= Html::encode($tool?->code ?? '—') ?></td>
                        <td><?= Html::encode($tool?->category?->name ?? '—') ?></td>
                        <td><?= Yii::$app->formatter->asDatetime($u->issued_at) ?></td>
                        <td>
                            <?php if ($expected): ?>
                                <b><?= Yii::$app->formatter->asDatetime($expected) ?></b>
                            <?php else: ?>
                                <span class="muted">не указан</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($overdue): ?>
                                <span class="badge badge-danger">Просрочен</span>
                            <?php elseif ($soon): ?>
                                <span class="badge badge-warning">Скоро возврат</span>
                            <?php elseif ($expected): ?>
                                <span class="badge badge-success">В сроке</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($tool): ?>
                                <a class="btn btn-sm" href="<?= Url::to(['/tool/view', 'id' => $tool->id]) ?>">Подробнее</a>
                                <?= Html::beginForm(['/tool-usage/return', 'id' => $u->id], 'post', ['style' => 'display:inline']) ?>
                                <?= Html::submitButton('Вернуть', ['class' => 'btn btn-sm btn-primary', 'data-confirm' => 'Подтвердить возврат инструмента?']) ?>
                                <?= Html::endForm() ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
