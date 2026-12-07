<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\Translator;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_merge;
use function array_values;

use const SORT_ASC;

/**
 * This is the model class for table "salmon_title2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $splatnet
 */
final class SalmonTitle2 extends ActiveRecord
{
    use openapi\Util;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_title2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['splatnet'], 'default', 'value' => null],
            [['splatnet'], 'integer'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 64],
            [['key'], 'unique'],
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
            'key' => 'Key',
            'name' => 'Name',
            'splatnet' => 'Splatnet',
        ];
    }

    public function getTranslatedName(?Gender $gender = null): string
    {
        $text = $this->name;
        if ($gender !== null) {
            if ($gender->id === 1) {
                $text = "{boy}{$text}";
            } else {
                $text = "{girl}{$text}";
            }
        }

        return Yii::t('app-salmon-title2', $text, [
            'boy' => '',
            'girl' => '',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(?Gender $gender = null): array
    {
        $text = $this->name;
        if ($gender !== null) {
            if ($gender->id === 1) {
                $text = "{boy}{$text}";
            } else {
                $text = "{girl}{$text}";
            }
        }

        return [
            'key' => $this->key,
            'splatnet' => $this->splatnet,
            'name' => Translator::translateToAll('app-salmon-title2', $text, [
                'boy' => '',
                'girl' => '',
            ]),
            'generic_name' => Translator::translateToAll('app-salmon-title2', $this->name),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::find()
            ->orderBy(['id' => SORT_ASC])
            ->all();

        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Salmon Run title information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc2', 'Title'),
                        'app-salmon-title2',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'splatnet' => static::oapiRef(openapi\SplatNet2ID::class),
                'name' => array_merge(openapi\Name::openApiSchema(), [
                    'description' => Yii::t('app-apidoc2', 'Salmon Run title (consider gender)'),
                ]),
                'generic_name' => array_merge(openapi\Name::openApiSchema(), [
                    'description' => Yii::t(
                        'app-apidoc2',
                        'Salmon Run title (doesn\'t consider gender)',
                    ),
                ]),
            ],
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            openapi\SplatNet2ID::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        return array_values(array_map(
            static fn (self $model): array => $model->toJsonArray(),
            static::find()
                ->orderBy(['id' => SORT_ASC])
                ->all(),
        ));
    }
}
