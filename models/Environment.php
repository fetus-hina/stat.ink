<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "environment".
 *
 * @property int $id
 * @property string $sha256sum
 * @property string $text
 *
 * @property Battle[] $battles
 * @property User[] $users
 */
final class Environment extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'environment';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['sha256sum', 'text'], 'required'],
            [['text'], 'string'],
            [['sha256sum'], 'string', 'max' => 43],
            [['sha256sum'], 'unique'],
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
            'sha256sum' => 'Sha256sum',
            'text' => 'Text',
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['env_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers(): ActiveQuery
    {
        return $this->hasMany(User::class, ['env_id' => 'id']);
    }
}
