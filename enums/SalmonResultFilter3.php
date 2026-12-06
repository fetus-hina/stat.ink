<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

use Yii;

use function vsprintf;

/**
 * The result of Salmon Run 3 jobs that the filter selects; the values are those of the filter form
 *
 * The cases are in the order of the options of the filter. No value (an empty one) selects every job.
 */
enum SalmonResultFilter3: string
{
    case Cleared = 'cleared';
    case ClearedKingAppear = 'cleared-king-appear';
    case ClearedKingDefeat = 'cleared-king-defeat';
    case ClearedKingFailed = 'cleared-king-failed';
    case Failed = 'failed';
    case FailedW1 = 'failed-w1';
    case FailedW2 = 'failed-w2';
    case FailedW3 = 'failed-w3';
    case FailedW4 = 'failed-w4';
    case FailedW5 = 'failed-w5';

    /**
     * Returns the option of the filter
     */
    public function label(): string
    {
        return match ($this) {
            self::Cleared => Yii::t('app-salmon2', 'Cleared'),
            self::ClearedKingAppear => self::kingLabel(Yii::t('app-salmon3', 'Appeared')),
            self::ClearedKingDefeat => self::kingLabel(Yii::t('app-salmon3', 'Defeated')),
            self::ClearedKingFailed => self::kingLabel(Yii::t('app-salmon3', 'Not Defeated')),
            self::Failed => Yii::t('app-salmon2', 'Failed'),
            self::FailedW1 => self::failedLabel(1),
            self::FailedW2 => self::failedLabel(2),
            self::FailedW3 => self::failedLabel(3),
            self::FailedW4 => self::failedLabel(4),
            self::FailedW5 => self::failedLabel(5),
        };
    }

    private static function kingLabel(string $kingResult): string
    {
        return vsprintf('%s / %s: %s', [
            Yii::t('app-salmon2', 'Cleared'),
            Yii::t('app-salmon3', 'King'),
            $kingResult,
        ]);
    }

    private static function failedLabel(int $wave): string
    {
        return Yii::t('app-salmon2', 'Failed in wave {waveNumber}', ['waveNumber' => $wave]);
    }
}
