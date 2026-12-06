<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v2;

use Override;
use app\components\behaviors\FixAttributesBehavior;

use function array_merge;

final class PostShoesForm extends BaseGearForm
{
    #[Override]
    public function behaviors(): array
    {
        return array_merge(parent::behaviors(), [
            [
                'class' => FixAttributesBehavior::class,
                'attributes' => [
                    'gear' => [
                        'sea_slug_volt_950s' => 'sea_slug_volt_95s',
                    ],
                ],
            ],
        ]);
    }

    #[Override]
    public function getType(): string
    {
        return 'shoes';
    }
}
