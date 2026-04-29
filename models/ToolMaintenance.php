<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $tool_id
 * @property string $type
 * @property string|null $description
 * @property string $performed_at
 *
 * @property Tool $tool
 */
class ToolMaintenance extends ActiveRecord
{
    const TYPE_REPAIR      = 'repair';
    const TYPE_INSPECTION  = 'inspection';
    const TYPE_CLEANING    = 'cleaning';
    const TYPE_REPLACEMENT = 'replacement';

    public static function tableName(): string { return 'tool_maintenance'; }

    public function rules(): array
    {
        return [
            [['tool_id', 'type', 'performed_at'], 'required'],
            [['tool_id'], 'integer'],
            [['performed_at'], 'safe'],
            [['description'], 'string'],
            [['type'], 'in', 'range' => array_keys(self::typeList())],
            [['tool_id'], 'exist', 'targetClass' => Tool::class, 'targetAttribute' => 'id'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'tool_id' => 'Инструмент',
            'type' => 'Тип',
            'description' => 'Описание',
            'performed_at' => 'Выполнено',
        ];
    }

    public static function typeList(): array
    {
        return [
            self::TYPE_REPAIR      => 'Ремонт',
            self::TYPE_INSPECTION  => 'Осмотр/поверка',
            self::TYPE_CLEANING    => 'Чистка',
            self::TYPE_REPLACEMENT => 'Замена/списание',
        ];
    }

    public function getTypeLabel(): string
    {
        return self::typeList()[$this->type] ?? $this->type;
    }

    public function getTool() { return $this->hasOne(Tool::class, ['id' => 'tool_id']); }
}
