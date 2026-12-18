<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeImmutable;
use Yii;
use app\attributes\InjectTo;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\JsonTime;
use app\components\helpers\TypeHelper;
use app\models\SalmonStats2;
use app\models\openapi\DateTime;
use app\models\openapi\Util;
use yii\helpers\Html;

use function array_filter;
use function array_merge;

/**
 * Represents SalmonStats2 in the API responses and the API document
 */
#[InjectTo([SalmonStats2::class])]
trait SalmonStats2JsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        $timestamp = static fn (mixed $value): ?JsonTime => DateTimeFormatter::dateTimeToJsonTime(
            DateTimeHelper::parse(TypeHelper::stringOrNull($value)),
        );

        return [
            'work_count' => TypeHelper::intOrNull($this->work_count),
            'total_golden_eggs' => TypeHelper::intOrNull($this->total_golden_eggs),
            'total_eggs' => TypeHelper::intOrNull($this->total_eggs),
            'total_rescued' => TypeHelper::intOrNull($this->total_rescued),
            'total_point' => TypeHelper::intOrNull($this->total_point),
            'as_of' => $timestamp($this->as_of),
            'registered_at' => $timestamp($this->created_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $nullableBigint = static fn (
            string $descriptionEn,
            ?int $minValue = null,
            ?int $maxValue = null,
        ): array => array_filter(
            [
                'type' => 'integer',
                'format' => 'int64',
                'minimum' => $minValue,
                'maximum' => $maxValue,
                'nullable' => true,
                'description' => Html::encode(Yii::t('app-apidoc2', $descriptionEn)),
            ],
            static fn ($value): bool => $value !== null,
        );

        $timestamp = static fn (string $descriptionEn, bool $nullable): array => array_merge(DateTime::openApiSchema(), [
            'nullable' => $nullable,
            'description' => Html::encode(Yii::t('app-apidoc2', $descriptionEn)),
        ]);

        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Salmon Run stats'),
            'properties' => [
                'work_count' => $nullableBigint('Shifts (jobs) worked', 0),
                'total_golden_eggs' => $nullableBigint('Golden Eggs collected', 0),
                'total_eggs' => $nullableBigint('Power Eggs collected', 0),
                'total_rescued' => $nullableBigint('Crew members rescued', 0),
                'total_point' => $nullableBigint('Total points', 0),
                'as_of' => $timestamp('When this data was acquired', true),
                'registered_at' => $timestamp('When this data was sent', false),
            ],
            'example' => static::openapiExample(),
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openapiExample(): array
    {
        $ts = static fn (string $timestamp): JsonTime => DateTimeFormatter::dateTimeToJsonTime(
            new DateTimeImmutable($timestamp),
        );

        return [
            'work_count' => 388,
            'total_golden_eggs' => 4886,
            'total_eggs' => 177331,
            'total_rescued' => 780,
            'total_point' => 47034,
            'as_of' => $ts('2018-10-04T19:55:44+00:00'),
            'registered_at' => $ts('2018-10-04T19:55:45+00:00'),
        ];
    }
}
