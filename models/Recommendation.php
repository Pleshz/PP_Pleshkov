<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $tool_id
 * @property string $message
 * @property string $severity
 * @property int $is_resolved
 * @property string|null $created_at
 *
 * @property Tool $tool
 */
class Recommendation extends ActiveRecord
{
    const SEV_LOW    = 'low';
    const SEV_MEDIUM = 'medium';
    const SEV_HIGH   = 'high';

    public static function tableName(): string { return 'recommendation'; }

    public function rules(): array
    {
        return [
            [['tool_id', 'message', 'severity'], 'required'],
            [['tool_id', 'is_resolved'], 'integer'],
            [['message'], 'string', 'max' => 500],
            [['severity'], 'in', 'range' => array_keys(self::severityList())],
            [['tool_id'], 'exist', 'targetClass' => Tool::class, 'targetAttribute' => 'id'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'tool_id' => 'Инструмент',
            'message' => 'Сообщение',
            'severity' => 'Уровень',
            'is_resolved' => 'Решено',
            'created_at' => 'Создано',
        ];
    }

    public static function severityList(): array
    {
        return [
            self::SEV_LOW    => 'Низкий',
            self::SEV_MEDIUM => 'Средний',
            self::SEV_HIGH   => 'Высокий',
        ];
    }

    public function getSeverityLabel(): string
    {
        return self::severityList()[$this->severity] ?? $this->severity;
    }

    public function getSeverityBadgeClass(): string
    {
        return match ($this->severity) {
            self::SEV_HIGH   => 'badge-danger',
            self::SEV_MEDIUM => 'badge-warning',
            self::SEV_LOW    => 'badge-info',
            default => 'badge-secondary',
        };
    }

    public function getTool() { return $this->hasOne(Tool::class, ['id' => 'tool_id']); }
}
