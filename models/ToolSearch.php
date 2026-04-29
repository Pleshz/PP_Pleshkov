<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

class ToolSearch extends Tool
{
    public function rules(): array
    {
        return [
            [['id', 'category_id', 'workshop_id'], 'integer'],
            [['name', 'code', 'status'], 'safe'],
        ];
    }

    public function scenarios(): array { return Model::scenarios(); }

    public function search(array $params): ActiveDataProvider
    {
        $query = Tool::find()->with(['category', 'workshop']);

        $user = \Yii::$app->user->identity;

        // Ограничение по цеху (master/worker)
        $scope = $user->getWorkshopScope();
        if ($scope !== null) {
            $query->andWhere(['tool.workshop_id' => $scope]);
        }

        // Сотрудник видит только доступные инструменты
        $isWorker = $user->isWorker();
        if ($isWorker) {
            $query->andWhere(['tool.status' => Tool::STATUS_AVAILABLE]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        if (!($this->load($params) && $this->validate())) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'category_id' => $this->category_id,
            'workshop_id' => $this->workshop_id,
        ]);
        // Фильтр статуса не даём переопределять сотруднику
        if (!$isWorker) {
            $query->andFilterWhere(['status' => $this->status]);
        }
        $query->andFilterWhere(['like', 'name', $this->name])
              ->andFilterWhere(['like', 'code', $this->code]);

        return $dataProvider;
    }
}
