<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v3;

use Override;
use app\actions\api\v3\traits\ApiInitializerTrait;
use app\components\formatters\api\v3\WeaponApiFormatter;
use app\models\Weapon3;
use yii\web\ViewAction;

use function array_map;
use function array_values;

use const SORT_ASC;

final class WeaponAction extends ViewAction
{
    use ApiInitializerTrait;

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->apiInit();
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Override]
    public function run(bool $full = false): array
    {
        return array_values(array_map(
            static fn (Weapon3 $model): array => WeaponApiFormatter::toJson($model, $full),
            Weapon3::find()
                ->joinWith(['mainweapon', 'mainweapon.type'], true)
                ->with(['canonical', 'subweapon', 'weapon3Aliases'])
                ->orderBy([
                    '{{%weapon_type3}}.[[rank]]' => SORT_ASC,
                    '{{%weapon3}}.[[key]]' => SORT_ASC,
                ])
                ->all(),
        ));
    }
}
