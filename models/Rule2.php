<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Closure;
use Override;
use Yii;
use app\components\helpers\Translator;
use app\components\helpers\TypeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_values;

use const SORT_ASC;

/**
 * This is the model class for table "rule2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $short_name
 *
 * @property ModeRule2[] $modeRules
 * @property Mode2[] $modes
 */
final class Rule2 extends ActiveRecord
{
    use openapi\Util;

    #[Override]
    public static function tableName(): string
    {
        return 'rule2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'short_name'], 'required'],
            [['key', 'short_name'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['short_name'], 'unique'],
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
            'short_name' => 'Short Name',
        ];
    }

    /**
     * @return ActiveQuery<ModeRule2>
     */
    public function getModeRules(): ActiveQuery
    {
        return $this->hasMany(ModeRule2::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Mode2>
     */
    public function getModes(): ActiveQuery
    {
        return $this->hasMany(Mode2::class, ['id' => 'mode_id'])->viaTable('mode_rule2', ['rule_id' => 'id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'name' => Translator::translateToAll('app-rule2', $this->name),
        ];
    }

    /**
     * @template T
     * @param (Closure(ActiveQuery<self>): void)|null $queryCallback
     * @param (Closure(self): T)|string|null $valueCallback
     * @return ($valueCallback is Closure ? array<string, T> : array<string, mixed>)
     */
    public static function getSortedAll(
        ?string $mode,
        ?Closure $queryCallback = null,
        Closure|string|null $valueCallback = null,
    ): array {
        $query = static::find()->orderBy(['rule2.id' => SORT_ASC]);
        if (!TypeHelper::isBlank($mode)) {
            $query->innerJoinWith('modes')
                ->andWhere(['mode2.key' => $mode]);
        }

        if ($queryCallback !== null) {
            $queryCallback($query);
        }

        if ($valueCallback === null) {
            $valueCallback = static fn (self $row): string => Yii::t('app-rule2', $row->name);
        }

        return ArrayHelper::map($query->all(), 'key', $valueCallback);
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::find()->orderBy(['id' => SORT_ASC])->all();
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Mode information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc2', 'Mode'),
                        'app-rule2',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'name' => static::oapiRef(openapi\Name::class),
            ],
            'example' => $values[0]->toJsonArray(),
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            openapi\Name::class,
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
