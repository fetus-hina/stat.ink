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

use function array_map;
use function base64_encode;
use function count;
use function hash;
use function http_build_query;
use function rtrim;

/**
 * This is the model class for table "gear_configuration".
 *
 * @property int $id
 * @property string $finger_print
 * @property int|null $gear_id
 * @property int|null $primary_ability_id
 *
 * @property Ability|null $primaryAbility
 * @property Gear|null $gear
 * @property GearConfigurationSecondary[] $secondaries
 */
final class GearConfiguration extends ActiveRecord
{
    /**
     * @param array<int|null> $secondaryAbitilyIdList
     */
    public static function generateFingerPrint(?int $gearId, ?int $primaryAbilityId, array $secondaryAbitilyIdList): string
    {
        $data = [];
        if ($gearId > 0) {
            $data['gear'] = (int)$gearId;
        }
        if ($primaryAbilityId > 0) {
            $data['primary'] = (int)$primaryAbilityId;
        }
        if (count($secondaryAbitilyIdList)) {
            $data['secondary'] = [];
            foreach ($secondaryAbitilyIdList as $id) {
                if ($id > 0) {
                    $data['secondary'][] = (int)$id;
                } else {
                    $data['secondary'][] = 'none';
                }
            }
        }
        return rtrim(
            base64_encode(
                hash(
                    'sha256',
                    http_build_query($data, '', '&'),
                    true,
                ),
            ),
            '=',
        );
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'gear_configuration';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['finger_print'], 'required'],
            [['gear_id', 'primary_ability_id'], 'integer'],
            [['finger_print'], 'string', 'max' => 43],
            [['finger_print'], 'unique'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'finger_print' => 'Finger Print',
            'gear_id' => 'Gear ID',
            'primary_ability_id' => 'Primary Ability ID',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getPrimaryAbility()
    {
        return $this->hasOne(Ability::class, ['id' => 'primary_ability_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getGear()
    {
        return $this->hasOne(Gear::class, ['id' => 'gear_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getSecondaries()
    {
        return $this->hasMany(GearConfigurationSecondary::class, ['config_id' => 'id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'gear' => $this->gear ? $this->gear->toJsonArray() : null,
            'primary_ability' => $this->primaryAbility ? $this->primaryAbility->toJsonArray() : null,
            'secondary_abilities' => $this->secondaries
                ? array_map(
                    static fn ($o) => $o->toJsonArray(),
                    $this->secondaries,
                )
                : null,
        ];
    }
}
