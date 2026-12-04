<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\db;

use DateTimeZone;
use Yii;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use yii\db\Expression;

final class Now extends Expression
{
    public function __construct()
    {
        $time = DateTimeHelper::requestTimeFloat();
        $strtime = DateTimeFormatter::unixTimeToString(
            $time,
            new DateTimeZone('Etc/UTC'),
        );
        parent::__construct(Yii::$app->db->quoteValue($strtime));
    }
}
