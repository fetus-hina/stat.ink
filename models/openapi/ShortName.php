<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\openapi;

use Override;
use Yii;

use function array_merge;

final class ShortName extends Name
{
    /**
     * @return array<string, mixed>
     */
    #[Override]
    public static function openApiSchema(): array
    {
        return array_merge(parent::openApiSchema(), [
            'description' => Yii::t('app-apidoc1', 'Internationalized short name'),
        ]);
    }
}
