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
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "splatoon_version3".
 *
 * @property int $id
 * @property string $tag
 * @property int $group_id
 * @property string $name
 * @property-read string $release_at
 * @property-write string|ExpressionInterface $release_at
 *
 * @property Battle3[] $battle3s
 * @property SplatoonVersionGroup3 $group
 * @property Salmon3[] $salmon3s
 * @property StatWeapon3AssistPerVersion[] $statWeapon3AssistPerVersions
 * @property StatWeapon3DeathPerVersion[] $statWeapon3DeathPerVersions
 * @property StatWeapon3InkedPerVersion[] $statWeapon3InkedPerVersions
 * @property StatWeapon3KillOrAssistPerVersion[] $statWeapon3KillOrAssistPerVersions
 * @property StatWeapon3KillPerVersion[] $statWeapon3KillPerVersions
 * @property StatWeapon3SpecialPerVersion[] $statWeapon3SpecialPerVersions
 * @property StatWeapon3UsagePerVersion[] $statWeapon3UsagePerVersions
 */
final class SplatoonVersion3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatoon_version3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['tag', 'group_id', 'name', 'release_at'], 'required'],
            [['group_id'], 'default', 'value' => null],
            [['group_id'], 'integer'],
            [['release_at'], 'safe'],
            [['tag'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['group_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersionGroup3::class, 'targetAttribute' => ['group_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'tag' => 'Tag',
            'group_id' => 'Group ID',
            'name' => 'Name',
            'release_at' => 'Release At',
        ];
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersionGroup3>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersionGroup3::class, ['id' => 'group_id']);
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon3s(): ActiveQuery
    {
        return $this->hasMany(Salmon3::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3AssistPerVersion>
     */
    public function getStatWeapon3AssistPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3AssistPerVersion::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3DeathPerVersion>
     */
    public function getStatWeapon3DeathPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3DeathPerVersion::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3InkedPerVersion>
     */
    public function getStatWeapon3InkedPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3InkedPerVersion::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3KillOrAssistPerVersion>
     */
    public function getStatWeapon3KillOrAssistPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3KillOrAssistPerVersion::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3KillPerVersion>
     */
    public function getStatWeapon3KillPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3KillPerVersion::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3SpecialPerVersion>
     */
    public function getStatWeapon3SpecialPerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3SpecialPerVersion::class, ['version_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon3UsagePerVersion>
     */
    public function getStatWeapon3UsagePerVersions(): ActiveQuery
    {
        return $this->hasMany(StatWeapon3UsagePerVersion::class, ['version_id' => 'id']);
    }
}
