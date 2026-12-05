<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Yii;
use app\components\helpers\DateTimeHelper;
use yii\base\Model;
use yii\validators\InlineValidator;

use function substr;

final class Spl2YearMonthForm extends Model
{
    private const string SPLATOON2_RELEASE_DATE = '2017-07-21';

    /**
     * @var int|string|null
     */
    public $year;
    /**
     * @var int|string|null
     */
    public $month;

    public ?DateTimeZone $timeZone = null;

    /**
     * DO NOT SET MANUALLY.
     * It is made public for unit testing purposes only.
     */
    public ?DateTimeImmutable $now = null;

    #[Override]
    public function formName(): string
    {
        return '';
    }

    #[Override]
    public function rules(): array
    {
        $now = $this->getCurrentTimestamp();

        return [
            [['year', 'month'], 'required'],
            [['year'], 'integer',
                'min' => (int)substr(self::SPLATOON2_RELEASE_DATE, 0, 4),
                'max' => (int)$now->format('Y'),
            ],
            [['month'], 'integer',
                'min' => 1,
                'max' => 12,
            ],
            [['month'], 'validateYMCombination'],
        ];
    }

    /**
     * @param mixed $params
     * @param mixed $current
     */
    public function validateYMCombination(
        string $attribute,
        $params,
        InlineValidator $validator,
        $current,
    ): void {
        if ($this->hasErrors('year') || $this->hasErrors('month')) {
            return;
        }

        if ((int)$this->year === (int)substr(self::SPLATOON2_RELEASE_DATE, 0, 4)) {
            if ((int)$this->month < (int)substr(self::SPLATOON2_RELEASE_DATE, 5, 2)) {
                $this->addError(
                    $attribute,
                    Yii::t('yii', '{attribute} is not in the allowed range.', [
                        'attribute' => $attribute,
                    ]),
                );
                return;
            }
        }

        $now = $this->getCurrentTimestamp();
        if ((int)$this->year === (int)$now->format('Y')) {
            if ((int)$this->month > (int)$now->format('n')) {
                $this->addError(
                    $attribute,
                    Yii::t('yii', '{attribute} is not in the allowed range.', [
                        'attribute' => $attribute,
                    ]),
                );
                return;
            }
        }
    }

    public function getCurrentTimestamp(): DateTimeImmutable
    {
        if (!$this->now) {
            if (!$this->timeZone) {
                $this->timeZone = new DateTimeZone(Yii::$app->timeZone);
            }

            $this->now = new DateTimeImmutable()
                ->setTimestamp(DateTimeHelper::requestTime())
                ->setTimezone($this->timeZone);
        }

        return $this->now;
    }
}
