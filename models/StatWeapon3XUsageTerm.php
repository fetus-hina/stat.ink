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

/**
 * This is the model class for table "stat_weapon3_x_usage_term".
 *
 * @property int $id
 * @property string $key
 * @property string $term
 *
 * @property StatWeapon3XUsageRange[] $statWeapon3XUsageRanges
 */
final class StatWeapon3XUsageTerm extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_weapon3_x_usage_term';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'term'], 'required'],
            [['term'], 'string'],
            [['key'], 'string', 'max' => 32],
            [['key'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'term' => 'Term',
        ];
    }

    /**
     * @return ActiveQuery<StatWeapon3XUsageRange>
     */
    public function getStatWeapon3XUsageRanges(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3XUsageRange::class, ['term_id' => 'id']);
    }
}
