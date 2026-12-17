<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\Behavior;
use app\attributes\ExternalRules;
use app\attributes\InjectTo;
use app\components\behaviors\TimestampBehavior;
use app\components\helpers\DateTimeFormatter;
use app\models\SalmonStats2;
use yii\db\BaseActiveRecord;

use function filter_var;

use const FILTER_VALIDATE_INT;

#[InjectTo([SalmonStats2::class])]
#[Behavior(TimestampBehavior::class, config: [
    'attributes' => [
        BaseActiveRecord::EVENT_BEFORE_INSERT => ['created_at'],
    ],
])]
#[ExternalRules(ExternalRules::PREPEND, 'asOfRules')]
#[ExternalRules(ExternalRules::APPEND, 'countRules')]
trait SalmonStats2Trait
{
    /**
     * Takes as_of in the Unix time, too
     *
     * @return list<array<mixed>>
     */
    private function asOfRules(): array
    {
        return [
            [['as_of'], 'filter',
                'filter' => static function (mixed $value): mixed {
                    $unixTime = filter_var($value, FILTER_VALIDATE_INT);
                    return $unixTime !== false
                        ? DateTimeFormatter::unixTimeToString($unixTime)
                        : $value;
                },
            ],
        ];
    }

    /**
     * @return list<array<mixed>>
     */
    private function countRules(): array
    {
        return [
            [['work_count', 'total_golden_eggs', 'total_eggs', 'total_rescued', 'total_point'], 'integer', 'min' => 0],
        ];
    }
}
