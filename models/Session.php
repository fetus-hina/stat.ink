<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "session".
 *
 * @property string $id
 * @property int|null $expire
 * @property resource|null $data
 */
final class Session extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'session';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['expire', 'data'], 'default', 'value' => null],
            [['id'], 'required'],
            [['expire'], 'default', 'value' => null],
            [['expire'], 'integer'],
            [['data'], 'string'],
            [['id'], 'string', 'max' => 64],
            [['id'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'expire' => 'Expire',
            'data' => 'Data',
        ];
    }
}
