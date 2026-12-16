<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle3_played_with".
 *
 * @property int $user_id
 * @property string $name
 * @property string $number
 * @property string $ref_id
 * @property int $count
 * @property int $disconnect
 * @property int|null $count_teammate
 * @property int|null $count_opponent
 *
 * @property User $user
 */
final class Battle3PlayedWith extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'battle3_played_with';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['count_teammate', 'count_opponent'], 'default', 'value' => null],
            [['user_id', 'name', 'number', 'ref_id', 'count', 'disconnect'], 'required'],
            [['user_id', 'count', 'disconnect', 'count_teammate', 'count_opponent'], 'default', 'value' => null],
            [['user_id', 'count', 'disconnect', 'count_teammate', 'count_opponent'], 'integer'],
            [['name'], 'string', 'max' => 10],
            [['number', 'ref_id'], 'string', 'max' => 32],
            [['user_id', 'ref_id'], 'unique', 'targetAttribute' => ['user_id', 'ref_id']],
            [['user_id', 'name', 'number'], 'unique', 'targetAttribute' => ['user_id', 'name', 'number']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'name' => 'Name',
            'number' => 'Number',
            'ref_id' => 'Ref ID',
            'count' => 'Count',
            'disconnect' => 'Disconnect',
            'count_teammate' => 'Count Teammate',
            'count_opponent' => 'Count Opponent',
        ];
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
