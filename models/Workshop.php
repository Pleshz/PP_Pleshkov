<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string|null $location
 *
 * @property Tool[] $tools
 * @property User[] $users
 */
class Workshop extends ActiveRecord
{
    public static function tableName(): string { return 'workshop'; }

    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 150],
            [['location'], 'string', 'max' => 255],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Название цеха',
            'location' => 'Адрес',
        ];
    }

    public function getTools() { return $this->hasMany(Tool::class, ['workshop_id' => 'id']); }
    public function getUsers() { return $this->hasMany(User::class, ['workshop_id' => 'id']); }

    public function beforeDelete() 
    {
        if ($this->getUsers()->exists()) {
            $this->addError('id', 'Нельзя удалить цех, пока в нём есть люди.');
            return false;
        }

        return parent::beforeDelete();
    }

    public static function listAll(): array
    {
        return \yii\helpers\ArrayHelper::map(static::find()->orderBy('name')->all(), 'id', 'name');
    }
}
