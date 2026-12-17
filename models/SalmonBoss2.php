<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SalmonBoss2JsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_boss2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $splatnet
 * @property string|null $splatnet_str
 *
 * @property SalmonPlayer2[] $players
 * @property Salmon2[] $salmon
 * @property SalmonBossAppearance2[] $salmonBossAppearance2s
 * @property SalmonPlayerBossKill2[] $salmonPlayerBossKill2s
 */
final class SalmonBoss2 extends ActiveRecord
{
    use SalmonBoss2JsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_boss2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet', 'splatnet_str'], 'default', 'value' => null],
            [['key', 'name'], 'required'],
            [['splatnet'], 'default', 'value' => null],
            [['splatnet'], 'integer'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['splatnet_str'], 'string', 'max' => 64],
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
            'splatnet' => 'Splatnet',
            'splatnet_str' => 'Splatnet Str',
        ];
    }

    /**
     * @return ActiveQuery<SalmonPlayer2>
     */
    public function getPlayers(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayer2::class, ['id' => 'player_id'])->viaTable('salmon_player_boss_kill2', ['boss_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getSalmon(): ActiveQuery
    {
        return $this->hasMany(Salmon2::class, ['id' => 'salmon_id'])->viaTable('salmon_boss_appearance2', ['boss_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonBossAppearance2>
     */
    public function getSalmonBossAppearance2s(): ActiveQuery
    {
        return $this->hasMany(SalmonBossAppearance2::class, ['boss_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayerBossKill2>
     */
    public function getSalmonPlayerBossKill2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerBossKill2::class, ['boss_id' => 'id']);
    }
}
