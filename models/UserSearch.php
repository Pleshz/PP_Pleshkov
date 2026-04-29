<?php
namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

class UserSearch extends Model
{
    public $name;
    public $email;
    public $role;
    public $workshop_id;

    public function getName()
    {
        return $this->name;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function getRole()
    {
        return $this->role;
    }

    public function getWorkshop_id()
    {
        return $this->workshop_id;
    }


    public function rules(): array
    {
        return [
            [['name', 'email'], 'safe'],
            [['role'], 'in', 'range' => array_keys(User::roleList())],
            [['workshop_id'], 'integer'],
        ];
    }


    public function search(array $params): ActiveDataProvider
    {
        $query = User::find()->with('workshop');

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 25],
        ]);

        $this->load($params);

        $query->andFilterWhere([
            'workshop_id' => $this->workshop_id,
        ]);

        $query->andFilterWhere(['like', 'name', $this->name])
            ->andFilterWhere(['like', 'email', $this->email])
            ->andFilterWhere(['=','role', $this->role]);

        $query->orderBy('id DESC');

        return $dataProvider;
    }


    public function workshopList(): array
    {
        return Workshop::listAll();
    }


    public function roleList(): array
    {
        return User::roleList();
    }
}