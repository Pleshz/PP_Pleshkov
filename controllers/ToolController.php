<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use app\models\Tool;
use app\models\ToolSearch;
use app\models\ToolUsage;
use app\models\ToolMaintenance;
use app\models\User;

class ToolController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['actions' => ['index', 'view'], 'allow' => true, 'roles' => ['@']],
                    ['actions' => ['create', 'update', 'delete'], 'allow' => true,
                     'roles' => ['@'], 'matchCallback' => fn() => Yii::$app->user->identity->role !== User::ROLE_WORKER],
                    // Сотрудник не может выдавать инструмент (в т.ч. сам себе) — только мастер/админ
                    ['actions' => ['issue'], 'allow' => true,
                     'roles' => ['@'], 'matchCallback' => fn() => Yii::$app->user->identity->role !== User::ROLE_WORKER],
                    ['actions' => ['return-tool'], 'allow' => true, 'roles' => ['@']],
                    ['actions' => ['maintain'], 'allow' => true,
                     'roles' => ['@'], 'matchCallback' => fn() => Yii::$app->user->identity->role !== User::ROLE_WORKER],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['post'],
                    'issue'  => ['post'],
                    'return-tool' => ['post'],
                    'maintain' => ['post'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $searchModel = new ToolSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        return $this->render('index', compact('searchModel', 'dataProvider'));
    }

    public function actionView(int $id)
    {
        $tool = $this->findTool($id);
        $user = Yii::$app->user->identity;

        // Сотрудник может смотреть только доступные инструменты или те, что выданы лично ему
        if ($user->isWorker() && $tool->status !== Tool::STATUS_AVAILABLE) {
            $own = ToolUsage::find()
                ->where(['tool_id' => $tool->id, 'user_id' => $user->id, 'returned_at' => null])
                ->exists();
            if (!$own) {
                throw new ForbiddenHttpException('Доступ к этому инструменту закрыт.');
            }
        }
        return $this->render('view', ['tool' => $tool]);
    }

    public function actionCreate()
    {
        $user = Yii::$app->user->identity;
        $model = new Tool(['status' => Tool::STATUS_AVAILABLE]);
        // master — новый инструмент только в свой цех
        if ($user->isMaster()) {
            $model->workshop_id = $user->workshop_id;
        }
        if ($model->load(Yii::$app->request->post())) {
            if ($user->isMaster()) $model->workshop_id = $user->workshop_id; // защита от подмены
            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Инструмент добавлен.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }
        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id)
    {
        $model = $this->findTool($id);
        $user  = Yii::$app->user->identity;
        if ($model->load(Yii::$app->request->post())) {
            if ($user->isMaster()) $model->workshop_id = $user->workshop_id;
            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Изменения сохранены.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }
        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete(int $id)
    {
        $this->findTool($id)->delete();
        Yii::$app->session->setFlash('success', 'Инструмент удалён.');
        return $this->redirect(['index']);
    }

    /**
     * Выдача инструмента: создать ToolUsage + status=issued.
     * Сотрудник не может выдавать — даже самому себе. Только мастер/админ.
     */
    public function actionIssue(int $id)
    {
        $tool = $this->findTool($id);
        if ($tool->status !== Tool::STATUS_AVAILABLE) {
            throw new ForbiddenHttpException('Инструмент недоступен для выдачи.');
        }
        $user = Yii::$app->user->identity;

        // Доп. защита (хотя access-rule уже отсекает worker'а)
        if ($user->isWorker()) {
            throw new ForbiddenHttpException('Сотрудник не может выдавать инструменты.');
        }

        $targetUserId = (int) Yii::$app->request->post('user_id');
        if ($targetUserId <= 0) {
            Yii::$app->session->setFlash('error', 'Не указан получатель инструмента.');
            return $this->redirect(['view', 'id' => $tool->id]);
        }

        // Запрет: мастер/админ не может выдать инструмент самому себе
        if ($targetUserId === (int) $user->id) {
            Yii::$app->session->setFlash('error', 'Нельзя выдавать инструмент самому себе.');
            return $this->redirect(['view', 'id' => $tool->id]);
        }

        $target = User::findOne($targetUserId);
        if (!$target) {
            Yii::$app->session->setFlash('error', 'Получатель не найден.');
            return $this->redirect(['view', 'id' => $tool->id]);
        }
        // master — выдаёт только сотрудникам своего цеха
        if ($user->isMaster() && (int) $target->workshop_id !== (int) $user->workshop_id) {
            throw new ForbiddenHttpException('Можно выдавать только сотрудникам своего цеха.');
        }

        $expected = trim((string) Yii::$app->request->post('expected_return_at', ''));
        $expectedDb = $this->normalizeExpectedReturn($expected);

        $usage = new ToolUsage([
            'tool_id'            => $tool->id,
            'user_id'            => $targetUserId,
            'issued_at'          => date('Y-m-d H:i:s'),
            'expected_return_at' => $expectedDb,
            'notes'              => Yii::$app->request->post('notes'),
        ]);
        if (!$usage->save()) {
            Yii::$app->session->setFlash('error', 'Ошибка выдачи: ' . reset($usage->firstErrors));
            return $this->redirect(['view', 'id' => $tool->id]);
        }
        $tool->status = Tool::STATUS_ISSUED;
        $tool->save(false);

        Yii::$app->session->setFlash('success', 'Инструмент выдан.');
        return $this->redirect(['view', 'id' => $tool->id]);
    }

    public function actionReturnTool(int $id)
    {
        $tool = $this->findTool($id);
        $usage = ToolUsage::find()->where(['tool_id' => $tool->id, 'returned_at' => null])->one();
        if (!$usage) {
            Yii::$app->session->setFlash('error', 'Нет открытой выдачи для этого инструмента.');
            return $this->redirect(['view', 'id' => $tool->id]);
        }
        $user = Yii::$app->user->identity;
        if ($user->role === User::ROLE_WORKER && $usage->user_id !== $user->id) {
            throw new ForbiddenHttpException('Можно вернуть только свой инструмент.');
        }
        $usage->returned_at = date('Y-m-d H:i:s');
        $notes = Yii::$app->request->post('notes');
        if ($notes) $usage->notes = trim(($usage->notes ?? '') . "\n[Возврат] " . $notes);
        $usage->save(false);

        $tool->status = Tool::STATUS_AVAILABLE;
        $tool->save(false);

        Yii::$app->session->setFlash('success', 'Инструмент возвращён.');
        return $this->redirect(['view', 'id' => $tool->id]);
    }

    public function actionMaintain(int $id)
    {
        $tool = $this->findTool($id);

        // Запрет: нельзя отправить на обслуживание, пока инструмент выдан
        if ($tool->status === Tool::STATUS_ISSUED) {
            Yii::$app->session->setFlash('error', 'Сначала дождитесь возврата инструмента — пока он на руках, обслуживание невозможно.');
            return $this->redirect(['view', 'id' => $tool->id]);
        }

        $type = Yii::$app->request->post('type', ToolMaintenance::TYPE_INSPECTION);
        $desc = Yii::$app->request->post('description');

        $m = new ToolMaintenance([
            'tool_id'      => $tool->id,
            'type'         => $type,
            'description'  => $desc,
            'performed_at' => date('Y-m-d H:i:s'),
        ]);
        if (!$m->save()) {
            Yii::$app->session->setFlash('error', 'Ошибка: ' . reset($m->firstErrors));
            return $this->redirect(['view', 'id' => $tool->id]);
        }
        if ($type === ToolMaintenance::TYPE_REPLACEMENT) {
            $tool->status = Tool::STATUS_RETIRED;
        } else {
            $tool->status = Tool::STATUS_MAINTENANCE;
        }
        $tool->save(false);

        Yii::$app->session->setFlash('success', 'Запись обслуживания добавлена.');
        return $this->redirect(['view', 'id' => $tool->id]);
    }

    /**
     * Нормализует ввод даты из form (может быть "YYYY-MM-DD" или "YYYY-MM-DDTHH:MM").
     * Возвращает строку для БД либо null.
     */
    protected function normalizeExpectedReturn(string $value): ?string
    {
        if ($value === '') return null;
        $value = str_replace('T', ' ', $value);
        $ts = strtotime($value);
        if ($ts === false) return null;
        // Если пришла только дата — считаем срок концом дня
        if (strlen($value) <= 10) {
            $ts = strtotime($value . ' 23:59:59');
        }
        return date('Y-m-d H:i:s', $ts);
    }

    protected function findTool(int $id): Tool
    {
        $t = Tool::findOne($id);
        if (!$t) throw new NotFoundHttpException('Инструмент не найден.');

        // Ограничение по цеху: admin — всё; остальные — только свой цех
        $user = Yii::$app->user->identity;
        if (!$user->canAccessTool($t)) {
            throw new ForbiddenHttpException('Инструмент относится к другому цеху.');
        }
        return $t;
    }
}
