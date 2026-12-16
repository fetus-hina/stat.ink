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
 * This is the model class for table "region".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Splatfest[] $splatfests
 * @property Timezone[] $timezones
 */
final class Region extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'region';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 2],
            [['name'], 'string', 'max' => 64],
            [['key'], 'unique'],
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
            'key' => 'Key',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<Splatfest>
     */
    public function getSplatfests(): ActiveQuery
    {
        return $this->hasMany(Splatfest::class, ['region_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Timezone>
     */
    public function getTimezones(): ActiveQuery
    {
        return $this->hasMany(Timezone::class, ['region_id' => 'id']);
    }
}
