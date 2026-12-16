<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\GearConfiguration;
use app\models\GearConfigurationSecondary;
use yii\db\ActiveQuery;

use function base64_encode;
use function count;
use function hash;
use function http_build_query;
use function rtrim;

/**
 * Implements what gii does not generate for GearConfiguration
 *
 * @property GearConfigurationSecondary[] $secondaries
 */
#[InjectTo([GearConfiguration::class])]
trait GearConfigurationTrait
{
    /**
     * @param array<int|null> $secondaryAbitilyIdList
     */
    public static function generateFingerPrint(?int $gearId, ?int $primaryAbilityId, array $secondaryAbitilyIdList): string
    {
        $data = [];
        if ($gearId > 0) {
            $data['gear'] = $gearId;
        }
        if ($primaryAbilityId > 0) {
            $data['primary'] = $primaryAbilityId;
        }
        if (count($secondaryAbitilyIdList) !== 0) {
            $data['secondary'] = [];
            foreach ($secondaryAbitilyIdList as $id) {
                if ($id > 0) {
                    $data['secondary'][] = (int)$id;
                } else {
                    $data['secondary'][] = 'none';
                }
            }
        }
        return rtrim(
            base64_encode(
                hash(
                    'sha256',
                    http_build_query($data, '', '&'),
                    true,
                ),
            ),
            '=',
        );
    }

    /**
     * @return ActiveQuery<GearConfigurationSecondary>
     */
    public function getSecondaries(): ActiveQuery
    {
        return $this->hasMany(GearConfigurationSecondary::class, ['config_id' => 'id']);
    }
}
