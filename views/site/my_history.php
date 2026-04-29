<?php
/** @var yii\web\View $this */
/** @var app\models\ToolUsage[] $usages */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'История пользования';
?>

<div class="page-header">
    <div>
        <h1>История пользования инструментами</h1>
        <div class="muted">Все ваши выдачи и возвраты — от свежих к старым.</div>
    </div>
    <a class="btn" href="<?= Url::to(['/site/my-tools']) ?>">← К моим инструментам</a>
</div>

<div class="card" style="padding:0;">
    <?php if (!$usages): ?>
        <div class="muted" style="padding: 16px;">Записей пока нет.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Инструмент</th>
                        <th>Инв. номер</th>
                        <th>Цех</th>
                        <th>Выдан</th>
                        <th>Срок возврата</th>
                        <th>Возвращён</th>
                        <th>Длит. (ч)</th>
                        <th>Состояние</th>
                        <th>Примечание</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($usages as $u): ?>
                    <?php $tool = $u->tool; ?>
                    <tr>
                        <td>
                            <?php if ($tool): ?>
                                <a href="<?= Url::to(['/tool/view', 'id' => $tool->id]) ?>"><?= Html::encode($tool->name) ?></a>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td><?= Html::encode($tool?->code ?? '—') ?></td>
                        <td><?= Html::encode($tool?->workshop?->name ?? '—') ?></td>
                        <td><?= Yii::$app->formatter->asDatetime($u->issued_at) ?></td>
                        <td>
                            <?= $u->expected_return_at
                                ? Yii::$app->formatter->asDatetime($u->expected_return_at)
                                : '<span class="muted">—</span>' ?>
                        </td>
                        <td>
                            <?= $u->returned_at
                                ? Yii::$app->formatter->asDatetime($u->returned_at)
                                : '<span class="badge badge-warning">В работе</span>' ?>
                        </td>
                        <td><?= $u->getDurationHours() ?? '—' ?></td>
                        <td>
                            <?php if ($u->isOpen()): ?>
                                <?php if ($u->isOverdue()): ?>
                                    <span class="badge badge-danger">Просрочен</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">На руках</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge badge-success">Возвращён</span>
                            <?php endif; ?>
                        </td>
                        <td><?= nl2br(Html::encode($u->notes ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
