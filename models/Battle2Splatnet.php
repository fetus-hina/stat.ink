<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Throwable;
use Yii;
use yii\behaviors\AttributeTypecastBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\helpers\VarDumper;

use function array_merge;
use function is_array;
use function is_object;
use function is_string;
use function json_validate;

/**
 * This is the model class for table "battle2_splatnet".
 *
 * @property int $id
 * @property-read array<string, mixed>|object $json
 * @property-write array<string, mixed>|object|string $json
 *
 * @property Battle2 $battle
 */
final class Battle2Splatnet extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'battle2_splatnet';
    }

    #[Override]
    public function behaviors(): array
    {
        return array_merge(parent::behaviors(), [
            'typecast' => [
                'class' => AttributeTypecastBehavior::class,
                'attributeTypes' => [
                    'json' => static fn ($value): ?object => static::convertToObject($value),
                ],
                'typecastAfterValidate' => true,
                'typecastBeforeSave' => false,
                'typecastAfterSave' => false,
                'typecastAfterFind' => false,
            ],
        ]);
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'json'], 'required'],
            [['id'], 'integer'],
            [['json'], 'validateJson'],
            [['id'], 'exist', 'skipOnError' => true,
                'targetClass' => Battle2::class,
                'targetAttribute' => ['id' => 'id'],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'json' => 'Json',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle2::class, ['id' => 'id']);
    }

    public function validateJson(string $attr, mixed $params): void
    {
        if ($this->hasErrors($attr)) {
            return;
        }

        // Only an object or a JSON string is valid (a number such as 123 is not the data of SplatNet)
        $value = ArrayHelper::getValue($this, $attr);
        if (!is_object($value) && !(is_string($value) && json_validate($value))) {
            $this->addError($attr, 'Invalid or malformed JSON');
        }
    }

    protected static function convertToObject(mixed $value): ?object
    {
        $profileId = VarDumper::export($value);
        Yii::beginProfile($profileId, __METHOD__);
        try {
            if (is_object($value)) {
                Yii::debug('value is an object', __METHOD__);
                return $value;
            }

            if (is_array($value) && ArrayHelper::isAssociative($value)) {
                Yii::debug('value is an associative array', __METHOD__);
                return (object)$value;
            }

            if (is_string($value)) {
                Yii::debug('value is a string', __METHOD__);
                Yii::beginProfile('Decode JSON string', __METHOD__);
                try {
                    $value = Json::decode($value, false);
                    if (is_object($value)) {
                        Yii::debug('decoded value is an object', __METHOD__);
                        return $value;
                    } else {
                        Yii::debug('decoded value is NOT an object', __METHOD__);
                    }
                } finally {
                    Yii::endProfile('Decode JSON string', __METHOD__);
                }
            }
        } catch (Throwable $e) {
            Yii::error('Could not convert to object: ' . $e->getMessage(), __METHOD__);
        } finally {
            Yii::endProfile($profileId, __METHOD__);
        }

        Yii::warning('returns null', __METHOD__);
        return null;
    }
}
