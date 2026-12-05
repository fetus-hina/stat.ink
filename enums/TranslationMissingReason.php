<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

/**
 * Why a translation call has no message in the catalog
 *
 * The values are what `./yii i18n/check-keys` prints.
 */
enum TranslationMissingReason: string
{
    case MissingKey = 'missing_key';
    case MissingCatalog = 'missing_catalog';
}
