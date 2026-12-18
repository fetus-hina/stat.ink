<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use app\models\Ability3;
use jp3cki\uuid\Uuid;
use yii\helpers\Json;

use function array_map;
use function array_slice;
use function array_values;
use function count;

final class GearConfiguration3Fingerprint
{
    private const string NS_UUID = '7b4f7ada-5b54-11ed-b954-7085c2ac6926';

    /**
     * @param array<Ability3|null> $secondaries
     */
    public static function calc(null $gear, ?Ability3 $primary, array $secondaries): string
    {
        $data = self::makeData($primary, $secondaries);
        return (string)Uuid::v5(self::NS_UUID, Json::encode($data, 320));
    }

    /**
     * @param array<Ability3|null> $secondaries
     * @return array{gear: null, primary: string|null, secondary: list<string|null>}
     */
    private static function makeData(?Ability3 $primary, array $secondaries): array
    {
        $secondaries = array_values($secondaries);
        if (count($secondaries) > 3) {
            $secondaries = array_slice($secondaries, 0, 3);
        }

        return [
            'gear' => null,
            'primary' => $primary !== null ? $primary->key : null,
            'secondary' => array_map(
                static fn (?Ability3 $secondary): ?string => $secondary !== null ? $secondary->key : null,
                $secondaries,
            ),
        ];
    }
}
