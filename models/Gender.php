<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\Translator;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_values;
use function strtolower;

use const SORT_ASC;

/**
 * This is the model class for table "gender".
 *
 * @property int $id
 * @property string $name
 *
 * @property Battle[] $battles
 * @property FestTitleGender[] $festTitleGenders
 * @property FestTitle[] $titles
 */
final class Gender extends ActiveRecord
{
    use openapi\Util;

    #[Override]
    public static function tableName(): string
    {
        return 'gender';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'name'], 'required'],
            [['id'], 'integer'],
            [['name'], 'string', 'max' => 16],
            [['name'], 'unique'],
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
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['gender_id' => 'id']);
    }

    /**
     * @return ActiveQuery<FestTitleGender>
     */
    public function getFestTitleGenders(): ActiveQuery
    {
        return $this->hasMany(FestTitleGender::class, ['gender_id' => 'id']);
    }

    /**
     * @return ActiveQuery<FestTitle>
     */
    public function getTitles(): ActiveQuery
    {
        return $this
            ->hasMany(FestTitle::class, ['id' => 'title_id'])
            ->viaTable('fest_title_gender', ['gender_id' => 'id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => strtolower($this->name),
            'iso5218' => $this->id,
            'name' => Translator::translateToAll('app', $this->name),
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
            'description' => Yii::t('app-apidoc2', 'Gender information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc2', 'Gender'),
                        'app',
                        $values,
                        static fn (self $model): string => strtolower($model->name),
                    ),
                    ArrayHelper::getColumn(
                        $values,
                        static fn (self $model): string => strtolower($model->name),
                        false,
                    ),
                ),
                'iso5218' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'description' => Yii::t('app-apidoc2', 'Sex code defined in ISO 5218'),
                ],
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
    public static function openApiExample(): array
    {
        return array_values(array_map(
            static fn (self $model): array => $model->toJsonArray(),
            static::find()
                ->orderBy(['id' => SORT_ASC])
                ->all(),
        ));
    }
}
