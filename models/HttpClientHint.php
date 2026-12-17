<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\HttpClientHintTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "http_client_hint".
 *
 * @property int $id
 * @property string $hash
 * @property array<mixed> $value
 *
 * @property UserLoginHistory[] $userLoginHistories
 */
final class HttpClientHint extends ActiveRecord
{
    use HttpClientHintTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'http_client_hint';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['hash', 'value'], 'required'],
            [['value'], 'safe'],
            [['hash'], 'string', 'max' => 43],
            [['hash'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'hash' => 'Hash',
            'value' => 'Value',
        ];
    }

    /**
     * @return ActiveQuery<UserLoginHistory>
     */
    public function getUserLoginHistories(): ActiveQuery
    {
        return $this->hasMany(UserLoginHistory::class, ['client_hint_id' => 'id']);
    }
}
