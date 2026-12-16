<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Throwable;
use Yii;
use app\components\helpers\CriticalSection;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function mb_substr;
use function trim;

/**
 * This is the model class for table "team_nickname2".
 *
 * @property int $id
 * @property string $name
 *
 * @property Battle2[] $battle2s
 * @property Battle2[] $battle2s0
 */
final class TeamNickname2 extends ActiveRecord
{
    public static function findOrCreate(string $name): ?self
    {
        $name = mb_substr(trim($name), 0, 128, 'UTF-8');

        if (($model = static::findOne(['name' => $name])) !== null) {
            return $model;
        }

        try {
            $lock = Yii::createObject([
                'class' => CriticalSection::class,
                'name' => self::class,
                'timeout' => 0,
                'mutex' => Yii::$app->pgMutex,
            ])->enter();
            try {
                if (($model = static::findOne(['name' => $name])) !== null) {
                    return $model;
                }

                $model = Yii::createObject([
                    'class' => static::class,
                    'name' => $name,
                ]);
                if ($model->save()) {
                    return $model;
                }
            } finally {
                unset($lock);
            }
        } catch (Throwable $e) {
        }

        return null;
    }

    #[Override]
    public static function tableName(): string
    {
        return 'team_nickname2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 128],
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
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['my_team_nickname_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s0(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['his_team_nickname_id' => 'id']);
    }
}
