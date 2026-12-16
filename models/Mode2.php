<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Mode2JsonTrait;
use app\models\traits\Mode2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "mode2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Battle2[] $battle2s
 * @property ModeRule2[] $modeRule2s
 * @property Rule2[] $rules
 * @property StatWeapon2Result[] $statWeapon2Results
 */
final class Mode2 extends ActiveRecord
{
    use Mode2JsonTrait;
    use Mode2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'mode2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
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
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['mode_id' => 'id']);
    }

    /**
     * @return ActiveQuery<ModeRule2>
     */
    public function getModeRule2s(): ActiveQuery
    {
        return $this->hasMany(ModeRule2::class, ['mode_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Rule2>
     */
    public function getRules(): ActiveQuery
    {
        return $this->hasMany(Rule2::class, ['id' => 'rule_id'])->viaTable('mode_rule2', ['mode_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2Result>
     */
    public function getStatWeapon2Results(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2Result::class, ['mode_id' => 'id']);
    }
}
