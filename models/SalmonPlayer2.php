<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\DeleteResult;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function array_map;
use function array_merge;
use function hash;
use function hash_hmac;
use function hex2bin;
use function preg_match;
use function str_repeat;
use function substr;
use function trim;

use const SORT_ASC;
use const SORT_DESC;

/**
 * This is the model class for table "salmon_player2".
 *
 * @property int $id
 * @property int $work_id
 * @property bool $is_me
 * @property string|null $splatnet_id
 * @property string|null $name
 * @property int|null $special_id
 * @property int|null $rescue
 * @property int|null $death
 * @property int|null $golden_egg_delivered
 * @property int|null $power_egg_collected
 * @property int|null $species_id
 * @property int|null $gender_id
 *
 * @property SalmonBoss2[] $bosses
 * @property Gender|null $gender
 * @property SalmonPlayerBossKill2[] $salmonPlayerBossKill2s
 * @property SalmonPlayerSpecialUse2[] $salmonPlayerSpecialUse2s
 * @property SalmonPlayerWeapon2[] $salmonPlayerWeapon2s
 * @property SalmonSpecial2|null $special
 * @property Species2|null $species
 * @property Salmon2 $work
 *
 * @property-read ForceBlackout2|null $forceBlackout
 * @property-read SalmonPlayerBossKill2[] $bossKills
 * @property-read SalmonPlayerSpecialUse2[] $specialUses
 * @property-read SalmonPlayerWeapon2[] $weapons
 * @property-read string $anonymizeSeed
 * @property-read string $iconUrl
 * @property-read bool $isForceBlackouted
 * @property-read string $jdenticonHash
 * @property-read User|null $user
 */
final class SalmonPlayer2 extends ActiveRecord
{
    use openapi\Util;

    public bool $top_500 = false; // compat with BattlePlayer2 and used by PlayerName2Widget
    private User|false|null $user = false;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_player2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['work_id', 'is_me'], 'required'],
            [['work_id', 'special_id', 'rescue', 'death'], 'default', 'value' => null],
            [['golden_egg_delivered', 'power_egg_collected', 'species_id', 'gender_id'], 'default',
                'value' => null,
            ],
            [['work_id', 'special_id', 'rescue', 'death'], 'integer'],
            [['golden_egg_delivered', 'power_egg_collected', 'species_id', 'gender_id'], 'integer'],
            [['is_me'], 'boolean'],
            [['splatnet_id'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 10],
            [['gender_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Gender::class,
                'targetAttribute' => ['gender_id' => 'id'],
            ],
            [['work_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Salmon2::class,
                'targetAttribute' => ['work_id' => 'id'],
            ],
            [['special_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonSpecial2::class,
                'targetAttribute' => ['special_id' => 'id'],
            ],
            [['species_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Species2::class,
                'targetAttribute' => ['species_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'work_id' => 'Work ID',
            'is_me' => 'Is Me',
            'splatnet_id' => 'Splatnet ID',
            'name' => 'Name',
            'special_id' => 'Special ID',
            'rescue' => 'Rescue',
            'death' => 'Death',
            'golden_egg_delivered' => 'Golden Eggs Delivered',
            'power_egg_collected' => 'Power Eggs Collected',
            'species_id' => 'Species ID',
            'gender_id' => 'Gender ID',
        ];
    }

    /**
     * @return ActiveQuery<Gender>
     */
    public function getGender(): ActiveQuery
    {
        return $this->hasOne(Gender::class, ['id' => 'gender_id']);
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getWork(): ActiveQuery
    {
        return $this->hasOne(Salmon2::class, ['id' => 'work_id']);
    }

    /**
     * @return ActiveQuery<SalmonSpecial2>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(SalmonSpecial2::class, ['id' => 'special_id']);
    }

    /**
     * @return ActiveQuery<Species2>
     */
    public function getSpecies(): ActiveQuery
    {
        return $this->hasOne(Species2::class, ['id' => 'species_id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayerBossKill2>
     */
    public function getBossKills(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerBossKill2::class, ['player_id' => 'id'])
            ->with('boss');
    }

    /**
     * @return ActiveQuery<SalmonPlayerBossKill2>
     */
    public function getSalmonPlayerBossKill2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerBossKill2::class, ['player_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonBoss2>
     */
    public function getBosses(): ActiveQuery
    {
        return $this->hasMany(SalmonBoss2::class, ['id' => 'boss_id'])
            ->viaTable('salmon_player_boss_kill2', ['player_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayerSpecialUse2>
     */
    public function getSpecialUses(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerSpecialUse2::class, ['player_id' => 'id'])
            ->orderBy([
                'salmon_player_special_use2.player_id' => SORT_ASC,
                'salmon_player_special_use2.wave' => SORT_ASC,
            ]);
    }

    /**
     * @return ActiveQuery<SalmonPlayerSpecialUse2>
     */
    public function getSalmonPlayerSpecialUse2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerSpecialUse2::class, ['player_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayerWeapon2>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerWeapon2::class, ['player_id' => 'id'])
            ->with(['weapon'])
            ->orderBy([
                'salmon_player_weapon2.player_id' => SORT_ASC,
                'salmon_player_weapon2.wave' => SORT_ASC,
            ]);
    }

    /**
     * @return ActiveQuery<SalmonPlayerWeapon2>
     */
    public function getSalmonPlayerWeapon2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerWeapon2::class, ['player_id' => 'id']);
    }

    public function getJdenticonHash(): string
    {
        $id = $this->getAnonymizeSeed();
        if (preg_match('/^([0-9a-f]{2}+)[0-9a-f]?$/', $id, $match) === 1) {
            $id = TypeHelper::string(hex2bin($match[1]));
        }
        return substr(
            hash('sha256', $id, false),
            0,
            40,
        );
    }

    public function getAnonymizeSeed(): string
    {
        $value = trim($this->splatnet_id ?? '');
        return $value !== ''
            ? $value
            : hash_hmac('sha256', (string)$this->id, (string)$this->work_id);
    }

    public function getIconUrl(string $ext = 'svg'): string
    {
        if (($user = $this->getUser()) !== null) {
            return $user->getIconUrl($ext);
        }
        $hash = $this->getJdenticonHash();
        return Yii::getAlias('@jdenticon') . '/' . $hash . '.' . $ext;
    }

    /**
     * @return ActiveQuery<ForceBlackout2>
     */
    public function getForceBlackout(): ActiveQuery
    {
        return $this->hasOne(ForceBlackout2::class, ['splatnet_id' => 'splatnet_id']);
    }

    public function getIsForceBlackouted(): bool
    {
        return $this->forceBlackout !== null;
    }

    public function getUser(): ?User
    {
        if ($this->user === false) {
            $id = trim((string)$this->splatnet_id);
            if ($id === '') {
                $this->user = null;
            } else {
                $model = Splatnet2UserMap::find()
                    ->with('user')
                    ->andWhere(['splatnet_id' => $id])
                    ->orderBy(['battles' => SORT_DESC])
                    ->limit(1)
                    ->one();
                $this->user = $model->user ?? null;
            }
        }
        return $this->user;
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        if ($this->is_me) {
            $anonymize = false;
        } elseif ($this->getIsForceBlackouted()) {
            $anonymize = true;
        } else {
            $anonymize = false;
        }

        return [
            'splatnet_id' => $this->splatnet_id,
            'name' => $anonymize ? str_repeat('*', 10) : $this->name,
            'special' => $this->special_id !== null
                ? $this->special?->toJsonArray()
                : null,
            'rescue' => $this->rescue,
            'death' => $this->death,
            'golden_egg_delivered' => $this->golden_egg_delivered,
            'power_egg_collected' => $this->power_egg_collected,
            'species' => $this->species_id !== null
                ? $this->species?->toJsonArray()
                : null,
            'gender' => $this->gender_id !== null
                ? $this->gender?->toJsonArray()
                : null,
            'special_uses' => $this->specialUses !== []
                ? array_map(
                    static fn ($model): int => (int)$model->count,
                    $this->specialUses,
                )
                : null,
            'weapons' => $this->weapons !== []
                ? array_map(
                    static fn ($model): array => $model->weapon->toJsonArray(),
                    $this->weapons,
                )
                : null,
            'boss_kills' => $this->bossKills !== []
                ? array_map(
                    static fn ($model): array => $model->toJsonArray(),
                    $this->bossKills,
                )
                : null,
        ];
    }

    #[Override]
    public function delete(): int|false
    {
        return Yii::$app->db->transactionEx(function (): int|false {
            $profile = "Delete salmon_player2 (id={$this->id})";
            Yii::beginProfile($profile, __METHOD__);

            foreach ($this->bossKills as $_) {
                if (!DeleteResult::isDeleted($_->delete())) {
                    return false;
                }
            }

            foreach ($this->specialUses as $_) {
                if (!DeleteResult::isDeleted($_->delete())) {
                    return false;
                }
            }

            foreach ($this->weapons as $_) {
                if (!DeleteResult::isDeleted($_->delete())) {
                    return false;
                }
            }

            $result = parent::delete();
            Yii::endProfile($profile, __METHOD__);
            return $result;
        }, static fn (int|false $result): bool => !DeleteResult::isDeleted($result));
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Player results'),
            'properties' => [
                'splatnet_id' => [
                    'type' => 'string',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Unique ID of the player'),
                ],
                'name' => [
                    'type' => 'string',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Player name'),
                ],
                'special' => array_merge(Special2::openApiSchema(), [
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'What special weapon assigned'),
                ]),
                'rescue' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Number of times rescued other players'),
                ],
                'death' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'Number of times rescued by other players',
                    ),
                ],
                'golden_egg_delivered' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Golden Eggs delivered'),
                ],
                'power_egg_collected' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Power Eggs collected'),
                ],
                'species' => array_merge(Species2::openApiSchema(), [
                    'nullable' => true,
                ]),
                'gender' => array_merge(Gender::openApiSchema(), [
                    'nullable' => true,
                ]),
                'special_uses' => [
                    'type' => 'array',
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'How many times special weapon used in each wave',
                    ),
                    'items' => [
                        'type' => 'integer',
                        'format' => 'int32',
                        'minimum' => 0,
                        'maximum' => 2,
                    ],
                    'minItems' => 1,
                    'maxItems' => 3,
                ],
                'weapons' => [
                    'type' => 'array',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Weapons loaned in each wave'),
                    'items' => array_merge(SalmonMainWeapon2::openApiSchema(), [
                        'nullable' => true,
                    ]),
                    'minItems' => 1,
                    'maxItems' => 3,
                ],
                'boss_kills' => [
                    'type' => 'array',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Number of kills the boss salmonid'),
                    'items' => static::oapiRef(SalmonPlayerBossKill2::class),
                ],
            ],
            'example' => [],
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            SalmonPlayerBossKill2::class,
        ];
    }

    /**
     * @return array<mixed>
     */
    public static function openApiExample(): array
    {
        return [];
    }
}
