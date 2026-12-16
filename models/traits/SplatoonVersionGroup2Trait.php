<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeImmutable;
use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\models\SplatoonVersion2;
use app\models\SplatoonVersionGroup2;
use yii\db\ActiveQuery;

use const SORT_ASC;
use const SORT_DESC;

/**
 * Implements what gii does not generate for SplatoonVersionGroup2
 *
 * @property SplatoonVersion2[] $versions
 */
#[InjectTo([SplatoonVersionGroup2::class])]
trait SplatoonVersionGroup2Trait
{
    /**
     * @return ActiveQuery<SplatoonVersion2>
     */
    public function getVersions(): ActiveQuery
    {
        return $this->hasMany(SplatoonVersion2::class, ['group_id' => 'id']);
    }

    /**
     * @return array{DateTimeImmutable, DateTimeImmutable|null}
     */
    public function getAvailableDateRange(): array
    {
        return [
            $this->getReleaseDate(),
            $this->getObsoleteDate(),
        ];
    }

    public function getReleaseDate(): DateTimeImmutable
    {
        $firstVersion = SplatoonVersion2::find()
            ->andWhere(['group_id' => $this->id])
            ->orderBy(['released_at' => SORT_ASC])
            ->limit(1)
            ->one();

        return new DateTimeImmutable(
            TypeHelper::instanceOf($firstVersion, SplatoonVersion2::class)->released_at,
        );
    }

    public function getObsoleteDate(): ?DateTimeImmutable
    {
        $lastVersionOfThisGroup = TypeHelper::instanceOf(
            SplatoonVersion2::find()
                ->andWhere(['group_id' => $this->id])
                ->orderBy(['released_at' => SORT_DESC])
                ->limit(1)
                ->one(),
            SplatoonVersion2::class,
        );

        $nextVersion = SplatoonVersion2::find()
            ->andWhere(['>', 'released_at', $lastVersionOfThisGroup->released_at])
            ->orderBy(['released_at' => SORT_ASC])
            ->limit(1)
            ->one();

        return $nextVersion !== null
            ? new DateTimeImmutable($nextVersion->released_at)
            : null;
    }
}
