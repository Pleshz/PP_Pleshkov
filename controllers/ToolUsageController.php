<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use app\models\ToolUsageSearch;
use app\models\User;
use app\models\ToolUsage;

class ToolUsageController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [['allow' => true, 'roles' => ['@']]],
            ],
        ];
    }

    public function actionIndex()
    {
        $searchModel = new ToolUsageSearch();
        $params = Yii::$app->request->queryParams;
        $user = Yii::$app->user->identity;

        // Сотрудник — жёстко только свои выдачи (нельзя обойти через query string)
        if ($user->isWorker()) {
            unset($params['ToolUsageSearch']['user_id']);
            $params['ToolUsageSearch']['user_id'] = $user->id;
        }

        $dataProvider = $searchModel->search($params);

        // Дополнительная защита на уровне запроса
        if ($user->isWorker()) {
            $dataProvider->query->andWhere(['tool_usage.user_id' => (int) $user->id]);
        }

        // master — только выдачи по инструментам его цеха
        if ($user->isMaster()) {
            $dataProvider->query
                ->joinWith('tool AS t', false)
                ->andWhere(['t.workshop_id' => $user->workshop_id]);
        }

        return $this->render('index', compact('searchModel', 'dataProvider'));
    }

    public function actionReturn(int $id)
    {
        $model = ToolUsage::findOne($id);

        // Проверки доступа
        $user = Yii::$app->user->identity;
        if (!$model || $model->returned_at !== null) {
            Yii::$app->session->setFlash('error', 'Запись уже закрыта или не найдена.');
            return $this->redirect(['index']);
        }

        // Права доступа (аналогично index)
        if ($user->isWorker() && $model->user_id != $user->id) {
            throw new \yii\web\ForbiddenHttpException('Нет доступа к чужой записи.');
        }
        if ($user->isMaster() && $model->tool->workshop_id != $user->workshop_id) {
            throw new \yii\web\ForbiddenHttpException('Инструмент не из вашего цеха.');
        }

        if (Yii::$app->request->isPost) {
            $model->returned_at = new \yii\db\Expression('NOW()');
            if ($model->save(false)) { // false — не валидируем, только returned_at
                Yii::$app->session->setFlash('success', 'Инструмент отмечен как возвращённый.');
                return $this->redirect(['index']);
            }
        }

        return $this->render('return', ['model' => $model]);
    }
}
