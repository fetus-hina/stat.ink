<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\AgentTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "agent".
 *
 * @property int $id
 * @property string $name
 * @property string $version
 *
 * @property Battle2[] $battle2s
 * @property Battle3[] $battle3s
 * @property Battle[] $battles
 * @property Salmon2[] $salmon2s
 * @property Salmon3[] $salmon3s
 */
final class Agent extends ActiveRecord
{
    use AgentTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'agent';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['name', 'version'], 'required'],
            [['name'], 'string', 'max' => 64],
            [['version'], 'string', 'max' => 255],
            [['name', 'version'], 'unique', 'targetAttribute' => ['name', 'version']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'version' => 'Version',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['agent_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['agent_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['agent_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getSalmon2s(): ActiveQuery
    {
        return $this->hasMany(Salmon2::class, ['agent_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon3s(): ActiveQuery
    {
        return $this->hasMany(Salmon3::class, ['agent_id' => 'id']);
    }
}
