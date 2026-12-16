<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function microtime;
use function usleep;

/**
 * This is the model class for table "splatfest2_theme".
 *
 * @property int $id
 * @property string $name
 *
 * @property Battle2[] $battle2s
 * @property Battle2[] $battle2s0
 */
final class Splatfest2Theme extends ActiveRecord
{
    public static function findOrCreate(string $name): ?self
    {
        if (($model = static::findOne(['name' => $name])) !== null) {
            return $model;
        }
        if (!self::lockForFindOrCreate()) {
            return null;
        }
        try {
            // maybe created in another process while getting a lock
            if (($model = static::findOne(['name' => $name])) !== null) {
                return $model;
            }

            $model = Yii::createObject([
                'class' => static::class,
                'name' => $name,
            ]);
            if (!$model->save()) {
                // WTF
                return null;
            }
            return $model;
        } finally {
            self::freeForFindOrCreate();
        }
    }

    private static function lockForFindOrCreate(): bool
    {
        $timeout = microtime(true) + 30.0;
        while (microtime(true) <= $timeout) {
            if (Yii::$app->pgMutex->acquire(self::class)) {
                return true;
            }
            usleep(1);
        }
        return false;
    }

    private static function freeForFindOrCreate(): void
    {
        Yii::$app->pgMutex->release(self::class);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'splatfest2_theme';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 32],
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
        return $this->hasMany(Battle2::class, ['my_team_fest_theme_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s0(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['his_team_fest_theme_id' => 'id']);
    }
}
