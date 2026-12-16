<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\helpers\Translator;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function array_filter;
use function array_shift;
use function count;

use const SORT_ASC;

/**
 * This is the model class for table "fest_title".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Battle[] $battles
 * @property FestTitleGender[] $festTitleGenders
 * @property Gender[] $genders
 */
final class FestTitle extends ActiveRecord
{
    /**
     * All the gendered names of the titles, by the title ID and the gender ID
     *
     * @var array<int, array<int, FestTitleGender>>|null
     */
    private static ?array $festTitleGenderCache = null;

    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()->with('festTitleGenders');
    }

    #[Override]
    public static function tableName(): string
    {
        return 'fest_title';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'key', 'name'], 'required'],
            [['id'], 'integer'],
            [['key'], 'string', 'max' => 16],
            [['key'], 'unique'],
            [['name'], 'string', 'max' => 32],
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
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['fest_title_id' => 'id']);
    }

    /**
     * @return ActiveQuery<FestTitleGender>
     */
    public function getFestTitleGenders(): ActiveQuery
    {
        return $this->hasMany(FestTitleGender::class, ['title_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gender>
     */
    public function getGenders(): ActiveQuery
    {
        return $this
            ->hasMany(Gender::class, ['id' => 'gender_id'])
            ->viaTable('fest_title_gender', ['title_id' => 'id']);
    }

    public function getName(?Gender $gender = null): string
    {
        // 性別不明なとき
        if ($gender === null) {
            return $this->name;
        }
        if (($festTitleGender = $this->getFestTitleGender($gender)) === null) {
            return $this->name;
        }
        return $festTitleGender->name;
    }

    private function getFestTitleGender(Gender $gender): ?FestTitleGender
    {
        // フェスの称号は全件とっても大した件数ではないので全部取得してキャッシュする
        if (self::$festTitleGenderCache === null) {
            $cache = [];
            $models = FestTitleGender::find()->orderBy(['title_id' => SORT_ASC, 'gender_id' => SORT_ASC])->all();
            foreach ($models as $model) {
                $cache[$model->title_id][$model->gender_id] = $model;
            }
            self::$festTitleGenderCache = $cache;
        }
        return self::$festTitleGenderCache[$this->id][$gender->id] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(?Gender $gender = null, ?string $theme = null): array
    {
        return [
            'key' => $this->key,
            'name' => (function () use ($gender, $theme): array {
                if ($gender === null) {
                    return Translator::translateToAll('app-fest', $this->name);
                }
                $genders = array_filter($this->festTitleGenders, static fn ($row): bool => $row->gender_id === $gender->id);
                if (count($genders) !== 1) {
                    return Translator::translateToAll('app-fest', $this->name);
                }
                return Translator::translateToAll('app-fest', array_shift($genders)->name, [
                    $theme ?? '***',
                    $theme ?? '***',
                ]);
            })(),
        ];
    }
}
