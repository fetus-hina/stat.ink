<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\LoginMethodTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "login_method".
 *
 * @property int $id
 * @property string $name
 *
 * @property UserLoginHistory[] $userLoginHistories
 */
final class LoginMethod extends ActiveRecord
{
    use LoginMethodTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'login_method';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'name'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['name'], 'string', 'max' => 64],
            [['id'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<UserLoginHistory>
     */
    public function getUserLoginHistories(): ActiveQuery
    {
        return $this->hasMany(UserLoginHistory::class, ['method_id' => 'id']);
    }
}
