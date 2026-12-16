<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\GearConfiguration2;
use app\models\GearConfigurationSecondary2;
use yii\db\ActiveQuery;
use yii\helpers\Json;

use function array_map;
use function base64_encode;
use function hash;
use function rtrim;

/**
 * Implements what gii does not generate for GearConfiguration2
 *
 * @property GearConfigurationSecondary2[] $secondaries
 */
#[InjectTo([GearConfiguration2::class])]
trait GearConfiguration2Trait
{
    /**
     * @param array<int|null> $secondaryAbitilyIdList
     */
    public static function generateFingerPrint(
        ?int $gearId,
        ?int $primaryAbilityId,
        array $secondaryAbitilyIdList,
    ): string {
        $data = [
            'gear' => $gearId > 0 ? $gearId : null,
            'primary' => $primaryAbilityId > 0 ? $primaryAbilityId : null,
            'secondary' => array_map(
                static fn ($id): ?int => $id > 0 ? (int)$id : null,
                $secondaryAbitilyIdList,
            ),
        ];
        return rtrim(
            base64_encode(
                hash('sha256', Json::encode($data), true),
            ),
            '=',
        );
    }

    /**
     * @return ActiveQuery<GearConfigurationSecondary2>
     */
    public function getSecondaries(): ActiveQuery
    {
        return $this->hasMany(GearConfigurationSecondary2::class, ['config_id' => 'id']);
    }
}
