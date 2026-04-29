<?php

namespace app\services;

use Yii;
use app\models\Recommendation;
use app\models\Tool;
use app\models\ToolUsage;
use app\models\ToolMaintenance;

/**
 * Генерация автоматических рекомендаций.
 * Правила:
 *   high   — просрочка возврата > N часов (config: overdueHoursHigh)
 *   medium — частое использование > K выдач за 7 дней (config: frequentUsagePerWeek)
 *   low    — только что выполнено обслуживание (inspection/cleaning)
 */
class RecommendationService
{
    public static function regenerate(): int
    {
        $params     = Yii::$app->params;
        $overdueHrs = (int) ($params['overdueHoursHigh']   ?? 24);
        $freqK      = (int) ($params['frequentUsagePerWeek'] ?? 5);
        $created    = 0;

        // --- HIGH: просрочка возврата ---
        // Если у выдачи указан срок возврата (expected_return_at) — берём его как deadline.
        // Иначе fallback на старую логику: issued_at + overdueHrs.
        $now       = date('Y-m-d H:i:s');
        $threshold = date('Y-m-d H:i:s', time() - $overdueHrs * 3600);
        $overdue = ToolUsage::find()
            ->where(['returned_at' => null])
            ->andWhere([
                'or',
                ['and', ['not', ['expected_return_at' => null]], ['<', 'expected_return_at', $now]],
                ['and', ['expected_return_at' => null], ['<=', 'issued_at', $threshold]],
            ])
            ->all();
        foreach ($overdue as $u) {
            if ($u->expected_return_at) {
                $msg = "Просрочен возврат: срок был {$u->expected_return_at}";
            } else {
                $msg = "Просрочка возврата более {$overdueHrs} ч (выдан {$u->issued_at})";
            }
            if (self::upsert($u->tool_id, $msg, Recommendation::SEV_HIGH)) $created++;
        }

        // --- MEDIUM: частое использование ---
        $weekAgo = date('Y-m-d H:i:s', time() - 7 * 86400);
        $rows = (new \yii\db\Query())
            ->select(['tool_id', 'cnt' => 'COUNT(*)'])
            ->from('tool_usage')
            ->where(['>=', 'issued_at', $weekAgo])
            ->groupBy('tool_id')
            ->having(['>', 'COUNT(*)', $freqK])
            ->all();
        foreach ($rows as $r) {
            $msg = "Высокая частота использования: {$r['cnt']} выдач за 7 дней";
            if (self::upsert((int)$r['tool_id'], $msg, Recommendation::SEV_MEDIUM)) $created++;
        }

        // --- LOW: после обслуживания ---
        $dayAgo = date('Y-m-d H:i:s', time() - 86400);
        $recent = ToolMaintenance::find()
            ->where(['>=', 'performed_at', $dayAgo])
            ->andWhere(['in', 'type', [ToolMaintenance::TYPE_INSPECTION, ToolMaintenance::TYPE_CLEANING]])
            ->all();
        foreach ($recent as $m) {
            $msg = "Выполнено обслуживание ({$m->getTypeLabel()}) — проверьте готовность";
            if (self::upsert($m->tool_id, $msg, Recommendation::SEV_LOW)) $created++;
        }

        return $created;
    }

    private static function upsert(int $toolId, string $message, string $severity): bool
    {
        $exists = Recommendation::find()
            ->where(['tool_id' => $toolId, 'message' => $message, 'is_resolved' => 0])
            ->exists();
        if ($exists) return false;
        $r = new Recommendation([
            'tool_id'     => $toolId,
            'message'     => $message,
            'severity'    => $severity,
            'is_resolved' => 0,
        ]);
        return $r->save();
    }
}
