<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v2;

use DateTimeImmutable;
use Override;
use Yii;
use app\components\behaviors\TrimAttributesBehavior;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\SalmonStats2;
use app\models\openapi\Util;
use yii\base\Model;
use yii\helpers\Html;

use function array_diff;
use function array_keys;
use function array_map;
use function array_sum;
use function implode;
use function is_numeric;

use const SORT_DESC;

final class PostSalmonStatsForm extends Model
{
    use Util;

    public const int SPLATOON2_4_1_RELEASED_AT = 1538528400;

    public mixed $work_count = null;
    public mixed $total_golden_eggs = null;
    public mixed $total_eggs = null;
    public mixed $total_rescued = null;
    public mixed $total_point = null;
    public mixed $as_of = null;

    public ?int $created_id = null;

    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => TrimAttributesBehavior::class,
                // created_id is an output, an int that trimming would turn into a string
                'targets' => array_diff(array_keys($this->attributes), ['created_id']),
            ],
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['as_of'], 'default', 'value' => static fn (self $model, string $attribute): int => DateTimeHelper::requestTime()],
            [['work_count', 'total_golden_eggs', 'total_eggs'], 'integer', 'min' => 0],
            [['total_rescued', 'total_point'], 'integer', 'min' => 0],
            [['as_of'], 'integer', 'min' => static::SPLATOON2_4_1_RELEASED_AT],
        ];
    }

    public function findPreviousStats(): ?SalmonStats2
    {
        if (!$this->validate()) {
            return null;
        }

        if (($user = Yii::$app->user->identity) === null) {
            return null;
        }

        $model = SalmonStats2::find()
            ->andWhere(['user_id' => $user->id])
            ->orderBy(['id' => SORT_DESC])
            ->limit(1)
            ->one();
        if ($model === null) {
            return null;
        }

        $params = [
            'work_count',
            'total_golden_eggs',
            'total_eggs',
            'total_rescued',
            'total_point',
        ];
        $mismatchCount = (int)array_sum(array_map(
            fn (string $param): int => self::isSameValue(TypeHelper::intOrNull($model->$param), $this->$param) ? 0 : 1,
            $params,
        ));
        if ($mismatchCount > 0) {
            return null;
        }

        return $model;
    }

    /**
     * Returns whether a posted value equals the saved one, as the loose comparison of this API told
     *
     * The posted value passed the trimming, which turns '' into null, and the integer validator, so it
     * is null or an integer string. An integer string equals the same int ("05" equals 5), a posted
     * null equals a saved 0 or null, and a saved null equals no posted string, not even "0".
     */
    private static function isSameValue(?int $saved, mixed $posted): bool
    {
        if ($posted === null) {
            return $saved === null || $saved === 0;
        }

        return $saved !== null && is_numeric($posted) && (int)$posted === $saved;
    }

    public function save(): bool
    {
        return Yii::$app->db->transactionEx(function (): bool {
            if (!$this->validate()) {
                return false;
            }

            if (($user = Yii::$app->user->identity) === null) {
                return false;
            }

            $model = Yii::createObject(SalmonStats2::class);
            $model->attributes = $this->attributes;
            $model->user_id = $user->id;
            if ($model->save()) {
                $this->created_id = $model->id;
                return true;
            }

            $this->addErrors($model->getErrors());
            return false;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Salmon Run stats (Grizzco Point Card)'),
            'properties' => [
                'work_count' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'description' => Yii::t('app-apidoc2', 'Shifts (jobs) worked'),
                ],
                'total_golden_eggs' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'description' => Yii::t('app-apidoc2', 'Golden Eggs collected'),
                ],
                'total_eggs' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'description' => Yii::t('app-apidoc2', 'Power Eggs collected'),
                ],
                'total_rescued' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'description' => Yii::t('app-apidoc2', 'Crew members rescued'),
                ],
                'total_point' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'description' => Yii::t('app-apidoc2', 'Total points'),
                ],
                'as_of' => [
                    'type' => 'integer',
                    'format' => 'int64',
                    'minimum' => static::SPLATOON2_4_1_RELEASED_AT,
                    'description' => implode("\n", [
                        Html::encode(
                            Yii::t('app-apidoc2', 'When this data was acquired in Unix timestamp'),
                        ),
                        '',
                        Html::encode(
                            Yii::t('app-apidoc2', 'Current date time will be used if omitted'),
                        ),
                    ]),
                ],
            ],
            'example' => static::openApiExample(),
        ];
    }

    /**
     * @return list<class-string>
     */
    public static function openApiDepends(): array
    {
        return [
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiExample(): array
    {
        return [
            'work_count' => 5436,
            'total_golden_eggs' => 77806,
            'total_eggs' => 3042663,
            'total_rescued' => 13258,
            'total_point' => 966048,
            'as_of' => new DateTimeImmutable('2019-11-08T04:08:05+09:00')->getTimestamp(),
        ];
    }
}
