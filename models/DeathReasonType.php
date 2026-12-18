<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\DeathReasonTypeJsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "death_reason_type".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property DeathReason[] $deathReasons
 */
final class DeathReasonType extends ActiveRecord
{
    use DeathReasonTypeJsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'death_reason_type';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
        ];
    }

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
     * @return ActiveQuery<DeathReason>
     */
    public function getDeathReasons(): ActiveQuery
    {
        return $this->hasMany(DeathReason::class, ['type_id' => 'id']);
    }
}
