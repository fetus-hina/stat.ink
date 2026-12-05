<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v2\salmon;

use Override;
use Yii;
use app\components\behaviors\AutoTrimAttributesBehavior;
use app\components\helpers\TypeHelper;
use app\components\validators\NotArrayValidator;
use app\models\Salmon2;
use app\models\SalmonEvent2;
use app\models\SalmonWaterLevel2;
use app\models\SalmonWave2;
use app\models\openapi\Util as OpenAPIUtil;
use yii\base\Model;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

use function array_keys;
use function array_map;
use function filter_var;
use function implode;

use const FILTER_VALIDATE_INT;
use const SORT_ASC;

final class Wave extends Model
{
    use OpenAPIUtil;

    /**
     * @var mixed
     */
    public $known_occurrence;
    /**
     * @var mixed
     */
    public $water_level;
    /**
     * @var mixed
     */
    public $golden_egg_quota;
    /**
     * @var mixed
     */
    public $golden_egg_appearances;
    /**
     * @var mixed
     */
    public $golden_egg_delivered;
    /**
     * @var mixed
     */
    public $power_egg_collected;

    #[Override]
    public function behaviors(): array
    {
        return [
            AutoTrimAttributesBehavior::class,
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            // Every attribute takes a scalar
            [array_keys($this->attributes), NotArrayValidator::class],
            [['known_occurrence', 'water_level'], 'string'],
            [['golden_egg_quota'], 'integer',
                'min' => 1,
                'max' => 25,
            ],
            [['golden_egg_appearances', 'golden_egg_delivered', 'power_egg_collected'], 'integer',
                'min' => 0,
            ],
            [['known_occurrence'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonEvent2::class,
                'targetAttribute' => ['known_occurrence' => 'key'],
            ],
            [['water_level'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonWaterLevel2::class,
                'targetAttribute' => ['water_level' => 'key'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'known_occurrence' => Yii::t('app-salmon2', 'Known Occurrence'),
            'water_level' => Yii::t('app-salmon2', 'Water Level'),
            'golden_egg_quota' => Yii::t('app-salmon2', 'Golden Egg quota'),
            'golden_egg_appearances' => Yii::t('app-salmon2', 'Golden Egg appearances'),
            'golden_egg_delivered' => Yii::t('app-salmon2', 'Golden Egg delivered'),
            'power_egg_collected' => Yii::t('app-salmon2', 'Power Egg collected'),
        ];
    }

    public function save(Salmon2 $work, int $waveNumber): bool
    {
        if (!$this->validate()) {
            return false;
        }

        return Yii::$app->db->transactionEx(function () use ($work, $waveNumber): bool {
            $int = static function ($value): ?int {
                if ($value === '' || $value === null) {
                    return null;
                }

                $value2 = filter_var($value, FILTER_VALIDATE_INT);
                if ($value2 === false) {
                    return null;
                }

                return $value2;
            };

            $keyValue = static function (string $class, ?string $key): ?int {
                if ($key === null) {
                    return null;
                }

                $model = $class::findOne(['key' => $key]);
                return $model instanceof ActiveRecord ? TypeHelper::int($model->getAttribute('id')) : null;
            };

            $model = Yii::createObject([
                'class' => SalmonWave2::class,
                'salmon_id' => (int)$work->id,
                'wave' => (int)$waveNumber,
                'event_id' => $keyValue(
                    SalmonEvent2::class,
                    TypeHelper::stringOrNull($this->known_occurrence),
                ),
                'water_id' => $keyValue(
                    SalmonWaterLevel2::class,
                    TypeHelper::stringOrNull($this->water_level),
                ),
                'golden_egg_quota' => $int($this->golden_egg_quota),
                'golden_egg_appearances' => $int($this->golden_egg_appearances),
                'golden_egg_delivered' => $int($this->golden_egg_delivered),
                'power_egg_collected' => $int($this->power_egg_collected),
            ]);

            if ($model->save()) {
                return true;
            }

            // copy errors
            foreach ($model->getErrors() as $attrName => $errors) {
                switch ($attrName) {
                    case 'event_id':
                        $attrName = 'known_occurrence';
                        break;

                    case 'water_id':
                        $attrName = 'water_level';
                        break;
                }

                foreach ($errors as $error) {
                    $this->addError($attrName, $error);
                }
            }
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
            'properties' => [
                'known_occurrence' => static::oapiKey(
                    implode("\n", [
                        Html::encode(Yii::t('app-apidoc2', 'Event')),
                        '',
                        Html::encode(Yii::t(
                            'app-apidoc2',
                            'Set `null`, empty string or omit the field if no event.',
                        )),
                        '',
                        static::oapiKeyValueTable(
                            Yii::t('app-apidoc2', 'Event'),
                            'app-salmon-event2',
                            SalmonEvent2::find()
                                ->orderBy(['key' => SORT_ASC])
                                ->asArray()
                                ->all(),
                            null,
                            null,
                            null,
                            ['splatnet'],
                        ),
                    ]),
                    array_map(
                        TypeHelper::string(...),
                        ArrayHelper::getColumn(
                            SalmonEvent2::find()
                                ->orderBy(['key' => SORT_ASC])
                                ->asArray()
                                ->all(),
                            'key',
                            false,
                        ),
                    ),
                    true, // replace description
                ),
                'water_level' => static::oapiKey(
                    implode("\n", [
                        Html::encode(Yii::t('app-apidoc2', 'Water level')),
                        '',
                        static::oapiKeyValueTable(
                            Yii::t('app-apidoc2', 'Water level'),
                            'app-salmon-tide2',
                            SalmonWaterLevel2::find()
                                ->orderBy(['id' => SORT_ASC])
                                ->asArray()
                                ->all(),
                            null,
                            null,
                            null,
                            ['splatnet'],
                        ),
                    ]),
                    array_map(
                        TypeHelper::string(...),
                        ArrayHelper::getColumn(
                            SalmonWaterLevel2::find()
                                ->orderBy(['id' => SORT_ASC])
                                ->asArray()
                                ->all(),
                            'key',
                            false,
                        ),
                    ),
                    true, // replace description
                ),
                'golden_egg_quota' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 1,
                    'maximum' => 25,
                    'description' => Yii::t('app-apidoc2', 'Quota'),
                ],
                'golden_egg_appearances' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'description' => Yii::t('app-apidoc2', 'Golden Egg appearances'),
                ],
                'golden_egg_delivered' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'description' => Yii::t('app-apidoc2', 'Golden Egg delivered'),
                ],
                'power_egg_collected' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'description' => Yii::t('app-apidoc2', 'Power Egg collected'),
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
            'known_occurrence' => null,
            'water_level' => 'high',
            'golden_egg_quota' => 18,
            'golden_egg_appearances' => 45,
            'golden_egg_delivered' => 24,
            'power_egg_collected' => 846,
        ];
    }
}
