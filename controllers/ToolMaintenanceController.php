<?php

namespace app\controllers;

use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\web\Controller;
use app\models\ToolMaintenance;
use app\models\User;

class ToolMaintenanceController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@'],
                     'matchCallback' => fn() => Yii::$app->user->identity->role !== User::ROLE_WORKER],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $query = ToolMaintenance::find()->with('tool')->orderBy(['performed_at' => SORT_DESC]);

        $user = Yii::$app->user->identity;
        if ($user->isMaster()) {
            $query->joinWith('tool AS t', false)
                ->andWhere(['t.workshop_id' => (int) $user->workshop_id]);
        }

        $dp = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 30],
        ]);
        return $this->render('index', ['dataProvider' => $dp]);
    }
}
