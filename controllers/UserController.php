<?php

namespace app\controllers;

use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use app\models\User;
use app\models\UserSearch;

class UserController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['actions' => ['profile', 'regenerate-token'], 'allow' => true, 'roles' => ['@']],
                    ['allow' => true, 'roles' => ['@'],
                     'matchCallback' => fn() => Yii::$app->user->identity->isAdmin()],
                ],
            ],
            'verbs' => ['class' => VerbFilter::class, 'actions' => [
                'delete' => ['post'], 'regenerate-token' => ['post'],
            ]],
        ];
    }

    public function actionIndex()
    {
        $searchModel = new UserSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $user = Yii::$app->user->identity;
        if (!$user->isAdmin()) {
            $dataProvider->query->andWhere(['workshop_id' => $user->workshop_id]);
        }

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'searchModel' => $searchModel,
        ]);
    }

    public function actionCreate()
    {
        $m = new User(['scenario' => 'create']);
        if ($m->load(Yii::$app->request->post()) && $m->save()) {
            Yii::$app->session->setFlash('success', 'Пользователь создан.');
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

        if (!$m->delete()) {
            Yii::$app->session->setFlash('error', 'Нельзя удалить пользователя, пока на нём есть инструменты.');
            return $this->redirect(['index']);
        }

        Yii::$app->session->setFlash('success', 'Удалено.');
        return $this->redirect(['index']);
    }

    public function actionProfile()
    {
        $m = Yii::$app->user->identity;
        return $this->render('profile', ['model' => $m]);
    }

    public function actionRegenerateToken()
    {
        $m = Yii::$app->user->identity;
        $m->regenerateAccessToken();
        Yii::$app->session->setFlash('success', 'Токен обновлён.');
        return $this->redirect(['profile']);
    }

    protected function find(int $id): User
    {
        $m = User::findOne($id);
        if (!$m) throw new NotFoundHttpException();
        return $m;
    }
}
