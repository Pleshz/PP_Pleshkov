<?php
/** @var yii\web\View $this */
/** @var app\models\Tool $tool */

use yii\helpers\Html;
use yii\helpers\Url;
use app\models\Tool;
use app\models\ToolMaintenance;
use app\models\User;

$this->title = 'Инструмент: ' . $tool->name;
$user = Yii::$app->user->identity;
$isAdminOrMaster = !$user->isWorker();
$currentUsage = $tool->currentUsage;
$usageUser = $currentUsage?->user;
$isOwnUsage = $currentUsage && $user->isWorker() && (int)$currentUsage->user_id === (int)$user->id;

// Минимально допустимое значение для поля «срок возврата»: завтра
$minReturnDate = date('Y-m-d\TH:i', strtotime('+1 hour'));
$defaultReturnDate = date('Y-m-d\TH:i', strtotime('+7 days'));
?>

<div class="page-header">
    <div>
        <h1><?= Html::encode($tool->name) ?></h1>
        <div class="muted">Инв. номер: <b><?= Html::encode($tool->code) ?></b>
            • <span class="badge <?= $tool->getStatusBadgeClass() ?>"><?= $tool->getStatusLabel() ?></span></div>
    </div>
    <div class="flex flex-gap">
        <a class="btn" href="<?= Url::to(['/tool/index']) ?>">← К списку</a>
        <?php if ($isAdminOrMaster): ?>
            <a class="btn" href="<?= Url::to(['/tool/update', 'id' => $tool->id]) ?>">Редактировать</a>
            <?= Html::beginForm(['/tool/delete', 'id' => $tool->id], 'post', ['style' => 'display:inline']) ?>
            <?= Html::submitButton('Удалить', ['class' => 'btn btn-danger', 'data-confirm' => 'Удалить инструмент?']) ?>
            <?= Html::endForm() ?>
        <?php endif; ?>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h3 class="card-title">Сведения</h3></div>
        <table class="data-table">
            <tbody>
                <tr><th>Категория</th><td><?= Html::encode($tool->category?->name ?? '—') ?></td></tr>
                <?php if ($isAdminOrMaster): ?>
                    <tr><th>Цех</th><td><?= Html::encode($tool->workshop?->name ?? '—') ?></td></tr>
                <?php endif; ?>
                <tr><th>Статус</th><td><span class="badge <?= $tool->getStatusBadgeClass() ?>"><?= $tool->getStatusLabel() ?></span></td></tr>
                <tr><th>Добавлен</th><td><?= Yii::$app->formatter->asDatetime($tool->created_at) ?></td></tr>
                <?php if ($currentUsage && $isAdminOrMaster): ?>
                    <tr><th>У кого сейчас</th><td><b><?= Html::encode($usageUser?->name) ?></b> (с <?= Yii::$app->formatter->asDatetime($currentUsage->issued_at) ?>)</td></tr>
                <?php endif; ?>
                <?php if ($currentUsage && $currentUsage->expected_return_at): ?>
                    <tr>
                        <th>Срок возврата</th>
                        <td>
                            <b><?= Yii::$app->formatter->asDatetime($currentUsage->expected_return_at) ?></b>
                            <?php if ($currentUsage->isOverdue()): ?>
                                <span class="badge badge-danger">Просрочено</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Операции</h3></div>

        <?php if ($tool->status === Tool::STATUS_AVAILABLE && $isAdminOrMaster): ?>
            <h4>Выдать инструмент</h4>
            <?= Html::beginForm(['/tool/issue', 'id' => $tool->id]) ?>
                <?php
                    // Получатель — сотрудники цеха (для мастера) / все (для админа), исключая самого выдающего
                    $workerQuery = User::find()->where(['<>', 'id', $user->id])->orderBy('name');
                    if ($user->isMaster()) {
                        $workerQuery->andWhere(['workshop_id' => $user->workshop_id]);
                    }
                    $workerOptions = \yii\helpers\ArrayHelper::map($workerQuery->all(), 'id', 'name');
                ?>
                <div class="form-group">
                    <label>Работник</label>
                    <?php if (empty($workerOptions)): ?>
                        <p class="muted">Нет доступных получателей. Добавьте сотрудника в цех.</p>
                    <?php else: ?>
                        <?= Html::dropDownList('user_id',
                            null,
                            $workerOptions,
                            ['class' => 'form-select', 'prompt' => '— выберите сотрудника —', 'required' => true]) ?>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Срок возврата</label>
                    <input type="datetime-local" name="expected_return_at"
                           min="<?= Html::encode($minReturnDate) ?>"
                           value="<?= Html::encode($defaultReturnDate) ?>"
                           class="form-control" required>
                    <small class="muted">Дата и время, до которых инструмент должен быть возвращён.</small>
                </div>
                <div class="form-group">
                    <label>Примечание</label>
                    <textarea name="notes" rows="2" class="form-control" placeholder="Задача, деталь, участок…"></textarea>
                </div>
                <?php if (!empty($workerOptions)): ?>
                    <?= Html::submitButton('Выдать', ['class' => 'btn btn-success']) ?>
                <?php endif; ?>
            <?= Html::endForm() ?>

        <?php elseif ($tool->status === Tool::STATUS_AVAILABLE && $user->isWorker()): ?>
            <p class="muted">Инструмент доступен. Обратитесь к мастеру для оформления выдачи.</p>

        <?php elseif ($tool->status === Tool::STATUS_ISSUED): ?>
            <?php if ($isAdminOrMaster || $isOwnUsage): ?>
                <h4>Вернуть инструмент</h4>
                <?= Html::beginForm(['/tool/return-tool', 'id' => $tool->id]) ?>
                    <div class="form-group">
                        <label>Комментарий при возврате</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Состояние, замечания…"></textarea>
                    </div>
                    <?= Html::submitButton('Принять возврат', ['class' => 'btn btn-primary']) ?>
                <?= Html::endForm() ?>
            <?php else: ?>
                <p class="muted">Инструмент сейчас выдан другому сотруднику.</p>
            <?php endif; ?>

        <?php else: ?>
            <p class="muted">Инструмент в статусе «<?= $tool->getStatusLabel() ?>». Операции выдачи/возврата недоступны.</p>
        <?php endif; ?>

        <?php if ($isAdminOrMaster): ?>
            <hr style="border:none; border-top:1px solid var(--c-border); margin:16px 0;">
            <h4>Обслуживание</h4>
            <?php if ($tool->status === Tool::STATUS_ISSUED): ?>
                <p class="muted">Нельзя отправить на обслуживание, пока инструмент находится у сотрудника. Дождитесь возврата.</p>
            <?php else: ?>
                <?= Html::beginForm(['/tool/maintain', 'id' => $tool->id]) ?>
                    <div class="form-group">
                        <label>Тип</label>
                        <?= Html::dropDownList('type', ToolMaintenance::TYPE_INSPECTION, ToolMaintenance::typeList(), ['class' => 'form-select']) ?>
                    </div>
                    <div class="form-group">
                        <label>Описание</label>
                        <textarea name="description" rows="2" class="form-control"></textarea>
                    </div>
                    <?= Html::submitButton('Зарегистрировать', ['class' => 'btn btn-warning']) ?>
                <?= Html::endForm() ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php if ($isAdminOrMaster): ?>
<div class="card">
    <div class="card-header"><h3 class="card-title">История выдач</h3></div>
    <?php if (!$tool->usages): ?>
        <div class="muted">Нет записей.</div>
    <?php else: ?>
        <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Работник</th><th>Выдан</th><th>Срок возврата</th><th>Возвращён</th><th>Длит. (ч)</th><th>Примечание</th></tr></thead>
            <tbody>
            <?php foreach ($tool->usages as $u): ?>
                <tr>
                    <td><?= Html::encode($u->user?->name) ?></td>
                    <td><?= Yii::$app->formatter->asDatetime($u->issued_at) ?></td>
                    <td><?= $u->expected_return_at ? Yii::$app->formatter->asDatetime($u->expected_return_at) : '—' ?></td>
                    <td><?= $u->returned_at ? Yii::$app->formatter->asDatetime($u->returned_at) : '<span class="badge badge-warning">В работе</span>' ?></td>
                    <td><?= $u->getDurationHours() ?? '—' ?></td>
                    <td><?= nl2br(Html::encode($u->notes ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">История обслуживания</h3></div>
    <?php if (!$tool->maintenances): ?>
        <div class="muted">Нет записей.</div>
    <?php else: ?>
        <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Дата</th><th>Тип</th><th>Описание</th></tr></thead>
            <tbody>
            <?php foreach ($tool->maintenances as $m): ?>
                <tr>
                    <td><?= Yii::$app->formatter->asDatetime($m->performed_at) ?></td>
                    <td><span class="badge badge-info"><?= $m->getTypeLabel() ?></span></td>
                    <td><?= Html::encode($m->description ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($tool->recommendations): ?>
<div class="card">
    <div class="card-header"><h3 class="card-title">Рекомендации</h3></div>
    <?php foreach ($tool->recommendations as $r): ?>
        <div class="rec-item sev-<?= $r->severity ?>">
            <div class="rec-body">
                <div><?= Html::encode($r->message) ?>
                    <?php if ($r->is_resolved): ?><span class="badge badge-success">Решено</span><?php endif; ?>
                </div>
                <div class="rec-meta">
                    <span class="badge <?= $r->getSeverityBadgeClass() ?>"><?= $r->getSeverityLabel() ?></span>
                    • <?= Yii::$app->formatter->asDatetime($r->created_at) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; /* isAdminOrMaster */ ?>
