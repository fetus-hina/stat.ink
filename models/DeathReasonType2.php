<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\DeathReasonType2JsonTrait;
use app\models\traits\DeathReasonType2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "death_reason_type2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property DeathReason2[] $deathReason2s
 */
final class DeathReasonType2 extends ActiveRecord
{
    use DeathReasonType2JsonTrait;
    use DeathReasonType2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'death_reason_type2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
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
     * @return ActiveQuery<DeathReason2>
     */
    public function getDeathReason2s(): ActiveQuery
    {
        return $this->hasMany(DeathReason2::class, ['type_id' => 'id']);
    }
}
