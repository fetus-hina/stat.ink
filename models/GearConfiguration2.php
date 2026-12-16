<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Json;

use function array_map;
use function base64_encode;
use function hash;
use function rtrim;

/**
 * This is the model class for table "gear_configuration2".
 *
 * @property int $id
 * @property string $finger_print
 * @property int|null $gear_id
 * @property int|null $primary_ability_id
 *
 * @property Ability2|null $primaryAbility
 * @property Gear2|null $gear
 * @property GearConfigurationSecondary2[] $secondaries
 */
final class GearConfiguration2 extends ActiveRecord
{
    /**
     * @param array<int|null> $secondaryAbitilyIdList
     */
    public static function generateFingerPrint(
        ?int $gearId,
        ?int $primaryAbilityId,
        array $secondaryAbitilyIdList,
    ): string {
        $data = [
            'gear' => $gearId > 0 ? $gearId : null,
            'primary' => $primaryAbilityId > 0 ? $primaryAbilityId : null,
            'secondary' => array_map(
                static fn ($id): ?int => $id > 0 ? (int)$id : null,
                $secondaryAbitilyIdList,
            ),
        ];
        return rtrim(
            base64_encode(
                hash('sha256', Json::encode($data), true),
            ),
            '=',
        );
    }

    #[Override]
    public static function tableName(): string
    {
        return 'gear_configuration2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['finger_print'], 'required'],
            [['gear_id', 'primary_ability_id'], 'default', 'value' => null],
            [['gear_id', 'primary_ability_id'], 'integer'],
            [['finger_print'], 'string', 'max' => 43],
            [['finger_print'], 'unique'],
            [['primary_ability_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Ability2::class,
                'targetAttribute' => ['primary_ability_id' => 'id'],
            ],
            [['gear_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Gear2::class,
                'targetAttribute' => ['gear_id' => 'id'],
            ],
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
            'finger_print' => 'Finger Print',
            'gear_id' => 'Gear ID',
            'primary_ability_id' => 'Primary Ability ID',
        ];
    }

    /**
     * @return ActiveQuery<Ability2>
     */
    public function getPrimaryAbility(): ActiveQuery
    {
        return $this->hasOne(Ability2::class, ['id' => 'primary_ability_id']);
    }

    /**
     * @return ActiveQuery<Gear2>
     */
    public function getGear(): ActiveQuery
    {
        return $this->hasOne(Gear2::class, ['id' => 'gear_id']);
    }

    /**
     * @return ActiveQuery<GearConfigurationSecondary2>
     */
    public function getSecondaries(): ActiveQuery
    {
        return $this->hasMany(GearConfigurationSecondary2::class, ['config_id' => 'id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'gear' => $this->gear !== null
                ? $this->gear->toJsonArray()
                : null,
            'primary_ability' => $this->primaryAbility !== null
                ? $this->primaryAbility->toJsonArray()
                : null,
            'secondary_abilities' => $this->secondaries !== []
                ? array_map(
                    static fn (?GearConfigurationSecondary2 $o): ?array => $o !== null ? $o->toJsonArray() : null,
                    $this->secondaries,
                )
                : null,
        ];
    }
}
