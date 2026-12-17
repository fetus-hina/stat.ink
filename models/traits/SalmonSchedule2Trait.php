<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeImmutable;
use Override;
use Yii;
use app\attributes\CustomQuery;
use app\attributes\InjectTo;
use app\components\helpers\BattleHelper;
use app\components\helpers\db\DeleteResult;
use app\models\SalmonSchedule2;
use app\models\SalmonWeapon2;
use app\models\query\SalmonSchedule2Query;
use yii\db\ActiveQuery;

use const SORT_ASC;

/**
 * Implements what gii does not generate for SalmonSchedule2
 *
 * @property SalmonWeapon2[] $weapons
 * @property-read int $period
 */
#[InjectTo([SalmonSchedule2::class])]
#[CustomQuery(SalmonSchedule2Query::class)]
trait SalmonSchedule2Trait
{
    /**
     * @return ActiveQuery<SalmonWeapon2>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(SalmonWeapon2::class, ['schedule_id' => 'id'])
            ->orderBy(['id' => SORT_ASC]);
    }

    public function getPeriod(): int
    {
        return BattleHelper::calcPeriod2(new DateTimeImmutable($this->start_at)->getTimestamp());
    }

    #[Override]
    public function delete(): int|false
    {
        return Yii::$app->db->transactionEx(function (): int|false {
            foreach ($this->weapons as $weapon) {
                if (!DeleteResult::isDeleted($weapon->delete())) {
                    return false;
                }
            }
            return parent::delete();
        }, static fn (int|false $result): bool => $result === false);
    }
}
