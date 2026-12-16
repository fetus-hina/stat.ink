<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_event3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Salmon3UserStatsEvent[] $salmon3UserStatsEvents
 * @property SalmonEvent3Alias[] $salmonEvent3Aliases
 * @property SalmonWave3[] $salmonWave3s
 * @property StatSalmon3TideEvent[] $statSalmon3TideEvents
 */
final class SalmonEvent3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_event3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 64],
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
     * @return ActiveQuery<Salmon3UserStatsEvent>
     */
    public function getSalmon3UserStatsEvents(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsEvent::class, ['event_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonEvent3Alias>
     */
    public function getSalmonEvent3Aliases(): ActiveQuery
    {
        return $this->hasMany(SalmonEvent3Alias::class, ['event_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonWave3>
     */
    public function getSalmonWave3s(): ActiveQuery
    {
        return $this->hasMany(SalmonWave3::class, ['event_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon3TideEvent>
     */
    public function getStatSalmon3TideEvents(): ActiveQuery
    {
        return $this->hasMany(StatSalmon3TideEvent::class, ['event_id' => 'id']);
    }
}
