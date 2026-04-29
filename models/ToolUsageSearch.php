<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

class ToolUsageSearch extends ToolUsage
{
    public $open;

    public function rules(): array
    {
        return [
            [['id', 'tool_id', 'user_id'], 'integer'],
            [['issued_at', 'returned_at', 'notes', 'open'], 'safe'],
        ];
    }

    public function scenarios(): array { return Model::scenarios(); }

    public function search(array $params): ActiveDataProvider
    {
        $query = ToolUsage::find()->with(['tool', 'user']);

        $dp = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 25],
            'sort' => ['defaultOrder' => ['issued_at' => SORT_DESC]],
        ]);

        $this->load($params);
        $query->andFilterWhere([
            'tool_id' => $this->tool_id,
            'user_id' => $this->user_id,
        ]);
        if ($this->open === '1') $query->andWhere(['returned_at' => null]);
        if ($this->open === '0') $query->andWhere(['not', ['returned_at' => null]]);

        return $dp;
    }
}
