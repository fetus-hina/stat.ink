<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\SalmonBoss3;
use app\models\SalmonBossAppearance3;
use yii\helpers\ArrayHelper;

use function ksort;

final class SalmonBossAppearanceApiFormatter
{
    /**
     * @var array<int, SalmonBoss3>|null
     */
    private static ?array $bosses = null;

    /**
     * @param SalmonBossAppearance3[] $models
     * @return array<string, array<string, mixed>>
     */
    public static function allToJson(array $models, bool $fullTranslate = false): array
    {
        $bosses = self::$bosses ??= ArrayHelper::index(
            SalmonBoss3::find()->with('salmonBoss3Aliases')->all(),
            'id',
        );

        $results = [];
        foreach ($models as $model) {
            $boss = $bosses[$model->boss_id];
            $results[$boss->key] = [
                'boss' => SalmonBossApiFormatter::toJson($boss, $fullTranslate),
                'appearances' => (int)$model->appearances,
                'defeated' => (int)$model->defeated,
                'defeated_by_me' => (int)$model->defeated_by_me,
            ];
        }
        ksort($results);
        return $results;
    }
}
