<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\battle3FilterForm\dropdownList;

use Yii;
use app\models\Battle3PlayedWith;
use app\models\User;

use function array_merge;
use function vsprintf;

use const SORT_ASC;
use const SORT_DESC;

trait PlayedWithDropdownListTrait
{
    /**
     * @return array{array<string, string>, array<string, string>}
     */
    public function getPlayedWithDropdown(?User $user, ?Battle3PlayedWith $currentFilter): array
    {
        return [
            array_merge(
                $currentFilter !== null
                    ? [$currentFilter->ref_id => self::formatPlayedWithName($currentFilter)]
                    : [],
                $this->getFrequentlyPlayedWithDropdown($user, $currentFilter),
            ),
            ['prompt' => Yii::t('app-filter', 'Played With')],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function getFrequentlyPlayedWithDropdown(
        ?User $user,
        ?Battle3PlayedWith $exclude,
    ): array {
        if ($user === null) {
            return [];
        }

        $models = Battle3PlayedWith::find()
            ->andWhere(['and',
                ['user_id' => $user->id],
                ['>', 'count', 1],
                $exclude !== null
                    ? ['<>', 'ref_id', $exclude->ref_id]
                    : '1 = 1',
            ])
            ->orderBy([
                'count' => SORT_DESC,
                'name' => SORT_ASC,
                'number' => SORT_ASC,
            ])
            ->limit(20)
            ->all();

        $results = [];
        foreach ($models as $model) {
            $results[$model->ref_id] = self::formatPlayedWithName($model);
        }

        return $results;
    }

    private static function formatPlayedWithName(Battle3PlayedWith $model): string
    {
        $formatter = Yii::$app->formatter;
        $count = $formatter->asInteger($model->count);
        if ($model->count_teammate !== null && $model->count_opponent !== null) {
            $count .= vsprintf(' [%s + %s]', [
                $formatter->asInteger($model->count_teammate),
                $formatter->asInteger($model->count_opponent),
            ]);
        }

        return vsprintf('%s #%s (×%s)', [
            $model->name,
            $model->number,
            $count,
        ]);
    }
}
