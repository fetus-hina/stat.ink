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

final class PostClothingForm extends BaseGearForm
{
    #[Override]
    public function behaviors(): array
    {
        return array_merge(parent::behaviors(), [
            [
                'class' => FixAttributesBehavior::class,
                'attributes' => [
                    'gear' => [
                        // https://github.com/frozenpandaman/splatnet2statink/commit/d6c6826e685ce2ccdedf4f941ba5b069d38df8d4
                        'kung-fu_zip_up' => 'kung_fu_zip_up',
                    ],
                ],
            ],
        ]);
    }

    #[Override]
    public function getType(): string
    {
        return 'clothing';
    }
}
