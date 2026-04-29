<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;
use app\models\LoginForm;
use app\models\Tool;
use app\models\ToolUsage;
use app\models\ToolMaintenance;
use app\models\Recommendation;
use app\models\User;
use app\models\Workshop;

class SiteController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['actions' => ['login', 'error'], 'allow' => true],
                    ['actions' => ['logout', 'index', 'my-tools', 'my-history'], 'allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['logout' => ['post']],
            ],
        ];
    }

    public function actions(): array
    {
        return [
            'error' => ['class' => 'yii\web\ErrorAction'],
        ];
    }

    public function actionIndex()
    {
        $user = Yii::$app->user->identity;

        // Сотрудник: упрощённый функционал — главная страница это «Мои инструменты»
        if ($user->isWorker()) {
            return $this->redirect(['site/my-tools']);
        }

        $wid = $user->isAdmin() ? null : (int) $user->workshop_id;

        $toolBase = Tool::find();
        if ($wid !== null) $toolBase->andWhere(['workshop_id' => $wid]);

        $openUsagesQ = ToolUsage::find()->where(['returned_at' => null]);
        if ($wid !== null) $openUsagesQ->joinWith('tool AS t', false)->andWhere(['t.workshop_id' => $wid]);

        $recsBase = Recommendation::find()->where(['is_resolved' => 0]);
        if ($wid !== null) $recsBase->joinWith('tool AS rt', false)->andWhere(['rt.workshop_id' => $wid]);

        $stats = [
            'tools_total'       => (int) (clone $toolBase)->count(),
            'tools_available'   => (int) (clone $toolBase)->andWhere(['status' => Tool::STATUS_AVAILABLE])->count(),
            'tools_issued'      => (int) (clone $toolBase)->andWhere(['status' => Tool::STATUS_ISSUED])->count(),
            'tools_maintenance' => (int) (clone $toolBase)->andWhere(['status' => Tool::STATUS_MAINTENANCE])->count(),
            'tools_retired'     => (int) (clone $toolBase)->andWhere(['status' => Tool::STATUS_RETIRED])->count(),
            'users_total'       => (int) User::find()->andFilterWhere(['workshop_id' => $wid])->count(),
            'workshops_total'   => $wid !== null ? 1 : (int) Workshop::find()->count(),
            'open_usages'       => (int) (clone $openUsagesQ)->count(),
            'recs_high'         => (int) (clone $recsBase)->andWhere(['severity' => 'high'])->count(),
            'recs_unresolved'   => (int) (clone $recsBase)->count(),
        ];

        $byStatus = [
            'Доступен'     => $stats['tools_available'],
            'Выдан'        => $stats['tools_issued'],
            'Обслуживание' => $stats['tools_maintenance'],
            'Списан'       => $stats['tools_retired'],
        ];

        // Распределение по цехам — только для админа
        $byWorkshop = [];
        if ($user->isAdmin()) {
            $byWorkshop = (new \yii\db\Query())
                ->select(['w.name', 'cnt' => 'COUNT(t.id)'])
                ->from(['w' => 'workshop'])
                ->leftJoin(['t' => 'tool'], 't.workshop_id = w.id')
                ->groupBy('w.id')
                ->orderBy(['w.name' => SORT_ASC])
                ->all();
        }

        $topUsersQ = (new \yii\db\Query())
            ->select(['u.name', 'cnt' => 'COUNT(tu.id)'])
            ->from(['tu' => 'tool_usage'])
            ->innerJoin(['u' => 'user'], 'u.id = tu.user_id')
            ->groupBy('u.id')
            ->orderBy(['cnt' => SORT_DESC])
            ->limit(5);
        if ($wid !== null) {
            $topUsersQ->innerJoin(['tt' => 'tool'], 'tu.tool_id = tt.id')
                      ->andWhere(['tt.workshop_id' => $wid]);
        }
        $topUsers = $topUsersQ->all();

        $recentRecsQ = Recommendation::find()
            ->with('tool')
            ->where(['is_resolved' => 0])
            ->orderBy(['recommendation.severity' => SORT_ASC, 'recommendation.created_at' => SORT_DESC])
            ->limit(6);
        if ($wid !== null) {
            $recentRecsQ->joinWith('tool AS rt2', false)->andWhere(['rt2.workshop_id' => $wid]);
        }
        $recentRecs = $recentRecsQ->all();

        return $this->render('index', compact('stats', 'byStatus', 'byWorkshop', 'topUsers', 'recentRecs'));
    }

    /**
     * Главная страница для сотрудника — выданные ему инструменты с датой возврата.
     */
    public function actionMyTools()
    {
        $user = Yii::$app->user->identity;

        $openUsages = ToolUsage::find()
            ->with(['tool.category', 'tool.workshop'])
            ->where(['user_id' => $user->id, 'returned_at' => null])
            ->orderBy(['expected_return_at' => SORT_ASC, 'issued_at' => SORT_ASC])
            ->all();

        return $this->render('my_tools', ['openUsages' => $openUsages]);
    }

    /**
     * История пользования инструментами для сотрудника.
     */
    public function actionMyHistory()
    {
        $user = Yii::$app->user->identity;

        $usages = ToolUsage::find()
            ->with(['tool.category', 'tool.workshop'])
            ->where(['user_id' => $user->id])
            ->orderBy(['issued_at' => SORT_DESC])
            ->all();

        return $this->render('my_history', ['usages' => $usages]);
    }

    public function actionLogin()
    {
        $this->layout = 'blank';
        if (!Yii::$app->user->isGuest) return $this->goHome();

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->redirect(['site/index']);
        }
        $model->password = '';
        return $this->render('login', ['model' => $model]);
    }

    public function actionLogout(): Response
    {
        Yii::$app->user->logout();
        return $this->redirect(['site/login']);
    }
}
