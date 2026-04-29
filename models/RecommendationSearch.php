<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

class RecommendationSearch extends Recommendation
{
    public function rules(): array
    {
        return [
            [['id', 'tool_id', 'is_resolved'], 'integer'],
            [['severity', 'message'], 'safe'],
        ];
    }

    public function scenarios(): array { return Model::scenarios(); }

    public function search(array $params): ActiveDataProvider
    {
        $query = Recommendation::find()->with('tool');
        $dp = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 25],
            'sort' => ['defaultOrder' => ['created_at' => SORT_DESC]],
        ]);
        $this->load($params);
        $query->andFilterWhere([
            'tool_id' => $this->tool_id,
            'severity' => $this->severity,
            'is_resolved' => $this->is_resolved,
        ])->andFilterWhere(['like', 'message', $this->message]);
        return $dp;
    }
}
