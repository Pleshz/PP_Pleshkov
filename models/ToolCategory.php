<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 *
 * @property Tool[] $tools
 */
class ToolCategory extends ActiveRecord
{
    public static function tableName(): string { return 'tool_category'; }

    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 150],
            [['description'], 'string'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Название',
            'description' => 'Описание',
        ];
    }

    public function getTools() { return $this->hasMany(Tool::class, ['category_id' => 'id']); }

    public static function listAll(): array
    {
        return \yii\helpers\ArrayHelper::map(static::find()->orderBy('name')->all(), 'id', 'name');
    }
}
