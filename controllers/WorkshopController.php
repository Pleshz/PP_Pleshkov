<?php

namespace app\controllers;

use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use app\models\Workshop;
use app\models\User;

class WorkshopController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    // Цеха — только админ. Мастер и сотрудник не имеют доступа.
                    ['allow' => true, 'roles' => ['@'],
                     'matchCallback' => fn() => Yii::$app->user->identity->isAdmin()],
                ],
            ],
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['delete' => ['post']]],
        ];
    }

    public function actionIndex()
    {
        $dp = new ActiveDataProvider(['query' => Workshop::find(), 'pagination' => ['pageSize' => 30]]);
        return $this->render('index', ['dataProvider' => $dp]);
    }

    public function actionCreate()
    {
        $m = new Workshop();
        if ($m->load(Yii::$app->request->post()) && $m->save()) {
            Yii::$app->session->setFlash('success', 'Цех создан.');
            return $this->redirect(['index']);
        }
        return $this->render('create', ['model' => $m]);
    }

    public function actionUpdate(int $id)
    {
        $m = $this->find($id);
        if ($m->load(Yii::$app->request->post()) && $m->save()) {
            Yii::$app->session->setFlash('success', 'Сохранено.');
            return $this->redirect(['index']);
        }
        return $this->render('update', ['model' => $m]);
    }

    public function actionDelete(int $id)
    {
        $m = $this->find($id);

        if(!$m->delete()) {
            Yii::$app->session->setFlash('error', 'Нельзя удалить цех, пока в нём есть люди');
            return $this->redirect(['index']);
        }

        // $this->find($id)->delete();
        Yii::$app->session->setFlash('success', 'Удалено.');
        return $this->redirect(['index']);
    }

    protected function find(int $id): Workshop
    {
        $m = Workshop::findOne($id);
        if (!$m) throw new NotFoundHttpException();
        return $m;
    }
}
