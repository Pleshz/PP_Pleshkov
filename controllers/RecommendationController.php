<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use app\models\Recommendation;
use app\models\RecommendationSearch;
use app\models\User;

class RecommendationController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    // Рекомендации скрыты от сотрудника — упрощённый функционал
                    ['actions' => ['index'], 'allow' => true, 'roles' => ['@'],
                     'matchCallback' => fn() => Yii::$app->user->identity->role !== User::ROLE_WORKER],
                    ['actions' => ['resolve', 'delete'], 'allow' => true, 'roles' => ['@'],
                     'matchCallback' => fn() => Yii::$app->user->identity->role !== User::ROLE_WORKER],
                    ['actions' => ['regenerate'], 'allow' => true, 'roles' => ['@'],
                     'matchCallback' => fn() => Yii::$app->user->identity->isAdmin()],
                ],
            ],
            'verbs' => ['class' => VerbFilter::class, 'actions' => [
                'resolve' => ['post'], 'delete' => ['post'], 'regenerate' => ['post'],
            ]],
        ];
    }

    public function actionIndex()
    {
        $searchModel  = new RecommendationSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $user = Yii::$app->user->identity;
        if (!$user->isAdmin()) {
            $dataProvider->query
                ->joinWith('tool AS t', false)
                ->andWhere(['t.workshop_id' => (int) $user->workshop_id]);
        }
        return $this->render('index', compact('searchModel', 'dataProvider'));
    }

    public function actionResolve(int $id)
    {
        $m = $this->find($id);
        $m->is_resolved = 1;
        $m->save(false);
        Yii::$app->session->setFlash('success', 'Рекомендация помечена как решённая.');
        return $this->redirect(['index']);
    }

    public function actionDelete(int $id)
    {
        $this->find($id)->delete();
        Yii::$app->session->setFlash('success', 'Удалено.');
        return $this->redirect(['index']);
    }

    /**
     * Перегенерация рекомендаций из веба (admin).
     */
    public function actionRegenerate()
    {
        $count = \app\services\RecommendationService::regenerate();
        Yii::$app->session->setFlash('success', "Пересчитано. Создано/обновлено: $count.");
        return $this->redirect(['index']);
    }

    protected function find(int $id): Recommendation
    {
        $m = Recommendation::findOne($id);
        if (!$m) throw new NotFoundHttpException();

        // master — только рекомендации по инструментам своего цеха
        $user = Yii::$app->user->identity;
        if (!$user->isAdmin() && $m->tool && (int) $m->tool->workshop_id !== (int) $user->workshop_id) {
            throw new ForbiddenHttpException('Рекомендация относится к другому цеху.');
        }
        return $m;
    }
}
