<?php

namespace app\commands;

use yii\console\Controller;
use yii\console\ExitCode;
use app\services\RecommendationService;

/**
 * Пересчёт автоматических рекомендаций.
 * Запуск: ./yii recommend
 * Планировщик OpenServer / cron: каждые 15–60 минут.
 */
class RecommendController extends Controller
{
    public function actionIndex(): int
    {
        $n = RecommendationService::regenerate();
        $this->stdout("Готово. Создано новых рекомендаций: $n\n");
        return ExitCode::OK;
    }
}
