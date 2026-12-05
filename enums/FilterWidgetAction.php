<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

/**
 * What the submit button of a filter widget does: search the battles, or summarize them
 */
enum FilterWidgetAction
{
    case Search;
    case Summarize;
}
