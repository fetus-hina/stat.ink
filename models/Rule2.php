<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Rule2JsonTrait;
use app\models\traits\Rule2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "rule2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $short_name
 *
 * @property Battle2[] $battle2s
 * @property Knockout2[] $knockout2s
 * @property ModeRule2[] $modeRule2s
 * @property Mode2[] $modes
 * @property Schedule2[] $schedule2s
 * @property StatWeapon2KdWinRate[] $statWeapon2KdWinRates
 * @property StatWeapon2Result[] $statWeapon2Results
 * @property StatWeapon2Tier[] $statWeapon2Tiers
 * @property StatWeapon2UseCountPerMonth[] $statWeapon2UseCountPerMonths
 * @property StatWeapon2UseCountPerWeek[] $statWeapon2UseCountPerWeeks
 * @property StatWeapon2UseCount[] $statWeapon2UseCounts
 */
final class Rule2 extends ActiveRecord
{
    use Rule2JsonTrait;
    use Rule2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'rule2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'short_name'], 'required'],
            [['key', 'short_name'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['short_name'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'short_name' => 'Short Name',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Knockout2>
     */
    public function getKnockout2s(): ActiveQuery
    {
        return $this->hasMany(Knockout2::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<ModeRule2>
     */
    public function getModeRule2s(): ActiveQuery
    {
        return $this->hasMany(ModeRule2::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Mode2>
     */
    public function getModes(): ActiveQuery
    {
        return $this->hasMany(Mode2::class, ['id' => 'mode_id'])->viaTable('mode_rule2', ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Schedule2>
     */
    public function getSchedule2s(): ActiveQuery
    {
        return $this->hasMany(Schedule2::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2KdWinRate>
     */
    public function getStatWeapon2KdWinRates(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2KdWinRate::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2Result>
     */
    public function getStatWeapon2Results(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2Result::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2Tier>
     */
    public function getStatWeapon2Tiers(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2Tier::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2UseCountPerMonth>
     */
    public function getStatWeapon2UseCountPerMonths(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2UseCountPerMonth::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2UseCountPerWeek>
     */
    public function getStatWeapon2UseCountPerWeeks(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2UseCountPerWeek::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2UseCount>
     */
    public function getStatWeapon2UseCounts(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2UseCount::class, ['rule_id' => 'id']);
    }
}
