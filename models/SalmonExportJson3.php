<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "salmon_export_json3".
 *
 * @property int $user_id
 * @property int $last_battle_id
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property Salmon3 $lastBattle
 * @property User $user
 */
final class SalmonExportJson3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_export_json3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'last_battle_id', 'updated_at'], 'required'],
            [['user_id', 'last_battle_id'], 'default', 'value' => null],
            [['user_id', 'last_battle_id'], 'integer'],
            [['updated_at'], 'safe'],
            [['user_id'], 'unique'],
            [['last_battle_id'], 'exist', 'skipOnError' => true, 'targetClass' => Salmon3::class, 'targetAttribute' => ['last_battle_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'last_battle_id' => 'Last Battle ID',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getLastBattle(): ActiveQuery
    {
        return $this->hasOne(Salmon3::class, ['id' => 'last_battle_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
