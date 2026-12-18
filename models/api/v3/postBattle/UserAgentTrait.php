<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v3\postBattle;

use Yii;
use app\components\helpers\CriticalSection;
use app\models\Agent;

trait UserAgentTrait
{
    // use TypeHelperTrait;

    protected static function userAgent(mixed $agentName, mixed $agentVersion): ?int
    {
        $agentName = self::strVal($agentName);
        $agentVersion = self::strVal($agentVersion);
        if ($agentName === null || $agentVersion === null) {
            return null;
        }

        // Find with Double-checked locking pattern
        $model = self::findAgent($agentName, $agentVersion);
        if ($model === null) {
            $lock = CriticalSection::lock(Agent::class, 60);
            try {
                $model = self::findAgent($agentName, $agentVersion);
                if ($model === null) {
                    $model = Yii::createObject([
                        'class' => Agent::class,
                        'name' => $agentName,
                        'version' => $agentVersion,
                    ]);

                    if (!$model->save()) {
                        return null;
                    }
                }
            } finally {
                unset($lock);
            }
        }

        return (int)$model->id;
    }

    private static function findAgent(string $agentName, string $agentVersion): ?Agent
    {
        return Agent::find()
            ->andWhere([
                'name' => $agentName,
                'version' => $agentVersion,
            ])
            ->limit(1)
            ->one();
    }
}
