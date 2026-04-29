<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property int|null $category_id
 * @property int|null $workshop_id
 * @property string $status
 * @property string|null $created_at
 *
 * @property ToolCategory|null $category
 * @property Workshop|null $workshop
 * @property ToolUsage[] $usages
 * @property ToolUsage|null $currentUsage
 * @property ToolMaintenance[] $maintenances
 * @property Recommendation[] $recommendations
 */
class Tool extends ActiveRecord
{
    const STATUS_AVAILABLE   = 'available';
    const STATUS_ISSUED      = 'issued';
    const STATUS_MAINTENANCE = 'maintenance';
    const STATUS_RETIRED     = 'retired';

    public static function tableName(): string { return 'tool'; }

    public function rules(): array
    {
        return [
            [['name', 'code', 'status'], 'required'],
            [['name'], 'string', 'max' => 180],
            [['code'], 'string', 'max' => 64],
            [['code'], 'unique'],
            [['category_id', 'workshop_id'], 'integer'],
            [['category_id'], 'exist', 'targetClass' => ToolCategory::class, 'targetAttribute' => 'id'],
            [['workshop_id'], 'exist', 'targetClass' => Workshop::class,    'targetAttribute' => 'id'],
            [['status'], 'in', 'range' => array_keys(self::statusList())],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Название',
            'code' => 'Инв. номер',
            'category_id' => 'Категория',
            'workshop_id' => 'Цех',
            'status' => 'Статус',
            'created_at' => 'Добавлен',
        ];
    }

    public static function statusList(): array
    {
        return [
            self::STATUS_AVAILABLE   => 'Доступен',
            self::STATUS_ISSUED      => 'Выдан',
            self::STATUS_MAINTENANCE => 'Обслуживание',
            self::STATUS_RETIRED     => 'Списан',
        ];
    }

    public function getStatusLabel(): string
    {
        return self::statusList()[$this->status] ?? $this->status;
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_AVAILABLE   => 'badge-success',
            self::STATUS_ISSUED      => 'badge-warning',
            self::STATUS_MAINTENANCE => 'badge-info',
            self::STATUS_RETIRED     => 'badge-secondary',
            default => 'badge-secondary',
        };
    }

    // ---------- Relations ----------
    public function getCategory() { return $this->hasOne(ToolCategory::class, ['id' => 'category_id']); }
    public function getWorkshop() { return $this->hasOne(Workshop::class, ['id' => 'workshop_id']); }
    public function getUsages()   { return $this->hasMany(ToolUsage::class, ['tool_id' => 'id'])->orderBy(['issued_at' => SORT_DESC]); }
    public function getCurrentUsage() {
        return $this->hasOne(ToolUsage::class, ['tool_id' => 'id'])->andWhere(['returned_at' => null]);
    }
    public function getMaintenances() { return $this->hasMany(ToolMaintenance::class, ['tool_id' => 'id'])->orderBy(['performed_at' => SORT_DESC]); }
    public function getRecommendations() { return $this->hasMany(Recommendation::class, ['tool_id' => 'id'])->orderBy(['created_at' => SORT_DESC]); }
}
