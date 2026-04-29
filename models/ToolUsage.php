<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $tool_id
 * @property int $user_id
 * @property string $issued_at
 * @property string|null $expected_return_at
 * @property string|null $returned_at
 * @property string|null $notes
 *
 * @property Tool $tool
 * @property User $user
 */
class ToolUsage extends ActiveRecord
{
    public static function tableName(): string { return 'tool_usage'; }

    public function rules(): array
    {
        return [
            [['tool_id', 'user_id', 'issued_at'], 'required'],
            [['tool_id', 'user_id'], 'integer'],
            [['issued_at', 'expected_return_at', 'returned_at'], 'safe'],
            [['notes'], 'string'],
            [['tool_id'], 'exist', 'targetClass' => Tool::class, 'targetAttribute' => 'id'],
            [['user_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => 'id'],
            [['expected_return_at'], 'validateExpectedReturn'],
        ];
    }

    public function validateExpectedReturn(string $attribute): void
    {
        if (empty($this->$attribute)) return;
        $issued = strtotime($this->issued_at);
        $expected = strtotime($this->$attribute);
        if ($issued && $expected && $expected <= $issued) {
            $this->addError($attribute, 'Дата возврата должна быть позже даты выдачи.');
        }
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'tool_id' => 'Инструмент',
            'user_id' => 'Работник',
            'issued_at' => 'Выдан',
            'expected_return_at' => 'Срок возврата',
            'returned_at' => 'Возвращён',
            'notes' => 'Примечание',
        ];
    }

    public function getTool() { return $this->hasOne(Tool::class, ['id' => 'tool_id']); }
    public function getUser() { return $this->hasOne(User::class, ['id' => 'user_id']); }

    public function isOpen(): bool { return $this->returned_at === null; }

    public function isOverdue(): bool
    {
        if (!$this->isOpen() || empty($this->expected_return_at)) return false;
        return strtotime($this->expected_return_at) < time();
    }

    public function getDurationHours(): ?float
    {
        if (!$this->returned_at) return null;
        return round((strtotime($this->returned_at) - strtotime($this->issued_at)) / 3600, 2);
    }
}
