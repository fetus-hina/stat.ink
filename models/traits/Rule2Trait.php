<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Closure;
use Yii;
use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\models\ModeRule2;
use app\models\Rule2;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;

use const SORT_ASC;

/**
 * Implements what gii does not generate for Rule2
 *
 * @property ModeRule2[] $modeRules
 */
#[InjectTo([Rule2::class])]
trait Rule2Trait
{
    /**
     * @return ActiveQuery<ModeRule2>
     */
    public function getModeRules(): ActiveQuery
    {
        return $this->hasMany(ModeRule2::class, ['rule_id' => 'id']);
    }

    /**
     * @template T
     * @param (Closure(ActiveQuery<self>): void)|null $queryCallback
     * @param (Closure(self): T)|string|null $valueCallback
     * @return ($valueCallback is Closure ? array<string, T> : array<string, mixed>)
     */
    public static function getSortedAll(
        ?string $mode,
        ?Closure $queryCallback = null,
        Closure|string|null $valueCallback = null,
    ): array {
        $query = static::find()->orderBy(['rule2.id' => SORT_ASC]);
        if (!TypeHelper::isBlank($mode)) {
            $query->innerJoinWith('modes')
                ->andWhere(['mode2.key' => $mode]);
        }

        if ($queryCallback !== null) {
            $queryCallback($query);
        }

        if ($valueCallback === null) {
            $valueCallback = static fn (self $row): string => Yii::t('app-rule2', $row->name);
        }

        return ArrayHelper::map($query->all(), 'key', $valueCallback);
    }
}
