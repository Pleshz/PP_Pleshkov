<?php

namespace app\controllers;

use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use app\models\ToolCategory;
use app\models\User;

class ToolCategoryController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    // Категории — только админ. Мастер и сотрудник не имеют доступа.
                    ['allow' => true, 'roles' => ['@'],
                     'matchCallback' => fn() => Yii::$app->user->identity->isAdmin()],
                ],
            ],
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['delete' => ['post']]],
        ];
    }

    public function actionIndex()
    {
        $dp = new ActiveDataProvider(['query' => ToolCategory::find(), 'pagination' => ['pageSize' => 30]]);
        return $this->render('index', ['dataProvider' => $dp]);
    }

    public function actionCreate()
    {
        $m = new ToolCategory();
        if ($m->load(Yii::$app->request->post()) && $m->save()) {
            Yii::$app->session->setFlash('success', 'Категория создана.');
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
        $this->find($id)->delete();
        Yii::$app->session->setFlash('success', 'Удалено.');
        return $this->redirect(['index']);
    }

    protected function find(int $id): ToolCategory
    {
        $m = ToolCategory::findOne($id);
        if (!$m) throw new NotFoundHttpException();
        return $m;
    }
}
