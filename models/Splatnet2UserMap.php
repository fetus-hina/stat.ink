<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "splatnet2_user_map".
 *
 * @property string $splatnet_id
 * @property int $user_id
 * @property int $battles
 *
 * @property User $user
 */
final class Splatnet2UserMap extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatnet2_user_map';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet_id', 'user_id', 'battles'], 'required'],
            [['user_id', 'battles'], 'default', 'value' => null],
            [['user_id', 'battles'], 'integer'],
            [['splatnet_id'], 'string', 'max' => 16],
            [['splatnet_id', 'user_id'], 'unique', 'targetAttribute' => ['splatnet_id', 'user_id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'splatnet_id' => 'Splatnet ID',
            'user_id' => 'User ID',
            'battles' => 'Battles',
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
