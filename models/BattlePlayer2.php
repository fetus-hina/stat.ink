<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\KillRatio;
use app\components\helpers\TypeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function hash;
use function hash_hmac;
use function hex2bin;
use function is_nan;
use function preg_match;
use function substr;
use function trim;

use const NAN;
use const SORT_DESC;

/**
 * This is the model class for table "battle_player2".
 *
 * @property int $id
 * @property int $battle_id
 * @property bool $is_my_team
 * @property bool $is_me
 * @property int|null $weapon_id
 * @property int|null $level
 * @property int|null $rank_in_team
 * @property int|null $kill
 * @property int|null $death
 * @property int|null $point
 * @property int|null $my_kill
 * @property int|null $kill_or_assist
 * @property int|null $special
 * @property int|null $rank_id
 * @property string|null $name
 * @property int|null $gender_id
 * @property int|null $fest_title_id
 * @property string|null $splatnet_id
 * @property int|null $star_rank
 * @property bool|null $top_500
 * @property int|null $species_id
 *
 * @property Battle2 $battle
 * @property FestTitle|null $festTitle
 * @property Gender|null $gender
 * @property Rank2|null $rank
 * @property Species2|null $species
 * @property Weapon2|null $weapon
 *
 * @property-read ForceBlackout2|null $forceBlackout
 * @property-read bool $isForceBlackouted
 * @property-read string $iconUrl
 * @property-read string $anonymizeSeed
 * @property-read bool $isDisconnected
 */
final class BattlePlayer2 extends ActiveRecord
{
    private User|false|null $user = false;

    #[Override]
    public function behaviors(): array
    {
        return [
            // [
            //     'class' => TrimAttributesBehavior::class,
            //     'targets' => array_keys($this->attributes),
            // ],
        ];
    }

    #[Override]
    public static function tableName(): string
    {
        return 'battle_player2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['battle_id', 'is_my_team', 'is_me'], 'required'],
            [['battle_id', 'weapon_id', 'rank_id', 'species_id', 'gender_id', 'fest_title_id', 'star_rank'], 'integer'],
            [['level'], 'integer', 'min' => 1, 'max' => 99],
            [['rank_in_team'], 'integer', 'min' => 1, 'max' => 4],
            [['kill', 'death', 'my_kill'], 'integer', 'min' => 0],
            [['kill_or_assist', 'special'], 'integer', 'min' => 0],
            [['point'], 'integer', 'min' => 0],
            [['is_my_team', 'is_me'], 'boolean'],
            [['name'], 'string', 'max' => 10],
            [['splatnet_id'], 'string', 'max' => 16],
            [['top_500'], 'boolean'],
            [['battle_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Battle2::class,
                'targetAttribute' => ['battle_id' => 'id'],
            ],
            [['weapon_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Weapon2::class,
                'targetAttribute' => ['weapon_id' => 'id'],
            ],
            [['rank_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Rank2::class,
                'targetAttribute' => ['rank_id' => 'id'],
            ],
            [['species_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Species2::class,
                'targetAttribute' => ['species_id' => 'id'],
            ],
            [['gender_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Gender::class,
                'targetAttribute' => ['gender_id' => 'id'],
            ],
            [['fest_title_id'], 'exist', 'skipOnError' => true,
                'targetClass' => FestTitle::class,
                'targetAttribute' => ['fest_title_id' => 'id'],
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
            'battle_id' => 'Battle ID',
            'is_my_team' => 'Is My Team',
            'is_me' => 'Is Me',
            'weapon_id' => 'Weapon ID',
            'level' => 'Level',
            'star_rank' => 'Star Rank',
            'rank_id' => 'Rank ID',
            'rank_in_team' => 'Rank In Team',
            'kill' => 'Kill',
            'death' => 'Death',
            'kill_or_assist' => 'Kill or Assist',
            'special' => 'Special',
            'point' => 'Point',
            'my_kill' => 'My Kill',
            'name' => 'Name',
            'gender_id' => 'Gender',
            'species_id' => 'Species',
            'fest_title_id' => 'Fest Title',
            'splatnet_id' => 'SplatNet ID',
            'top_500' => 'Is Top 500',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle2::class, ['id' => 'battle_id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }

    /**
     * @return ActiveQuery<Rank2>
     */
    public function getRank(): ActiveQuery
    {
        return $this->hasOne(Rank2::class, ['id' => 'rank_id']);
    }

    /**
     * @return ActiveQuery<Gender>
     */
    public function getGender(): ActiveQuery
    {
        return $this->hasOne(Gender::class, ['id' => 'gender_id']);
    }

    /**
     * @return ActiveQuery<Species2>
     */
    public function getSpecies(): ActiveQuery
    {
        return $this->hasOne(Species2::class, ['id' => 'species_id']);
    }

    /**
     * @return ActiveQuery<FestTitle>
     */
    public function getFestTitle(): ActiveQuery
    {
        return $this->hasOne(FestTitle::class, ['id' => 'fest_title_id']);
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
     * @see KillRatio::fromCounts()
     */
    public function getKillRatio(): ?float
    {
        return $this->kill === null || $this->death === null
            ? null
            : KillRatio::fromCounts($this->kill, $this->death);
    }

    /**
     * Returns the kill ratio to show, "N/A" without kills and deaths, or null when either of them is unknown
     */
    public function getFormattedKillRatio(): ?string
    {
        if ($this->kill === null || $this->death === null) {
            return null;
        }

        $ratio = $this->getKillRatio();
        return $ratio === null
            ? Yii::t('app', 'N/A')
            : Yii::$app->formatter->asDecimal($ratio, 2);
    }

    public function getKillRate(): ?float
    {
        if ($this->kill === null || $this->death === null) {
            return null;
        }
        if ($this->kill === 0 && $this->death === 0) {
            return NAN;
        }
        return $this->kill * 100 / ($this->kill + $this->death);
    }

    public function getFormattedKillRate(): ?string
    {
        $rate = $this->getKillRate();
        if ($rate === null) {
            return null;
        }
        if (is_nan($rate)) {
            return Yii::t('app', 'N/A');
        }
        $fmt = Yii::$app->formatter;
        return $fmt->asPercent($rate / 100, 2);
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

    public function getIconUrl(string $ext = 'svg'): string
    {
        if (($user = $this->getUser()) !== null) {
            return $user->getIconUrl($ext);
        }
        $hash = $this->getJdenticonHash();
        return Yii::getAlias('@jdenticon') . '/' . $hash . '.' . $ext;
    }

    public function getIsDisconnected(): bool
    {
        if ((string)$this->point === '') {
            return false;
        }
        return $this->point === 0;
    }

    public function getAnonymizeSeed(): string
    {
        $value = trim($this->splatnet_id ?? '');
        return $value !== ''
            ? $value
            : hash_hmac('sha256', (string)$this->id, (string)$this->battle_id);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(?Battle2 $battle = null): array
    {
        if ($battle === null && $this->fest_title_id !== null) {
            $battle = $this->battle;
        }
        return [
            'team' => $this->is_my_team ? 'my' : 'his',
            'is_me' => !!$this->is_me,
            'weapon' => $this->weapon_id !== null ? $this->weapon?->toJsonArray() : null,
            'level' => (string)$this->level === '' ? null : (int)$this->level,
            'rank' => $this->rank_id !== null ? $this->rank?->toJsonArray() : null,
            'star_rank' => (string)$this->star_rank === '' ? null : (int)$this->star_rank,
            'rank_in_team' => (string)$this->rank_in_team === '' ? null : (int)$this->rank_in_team,
            'kill' => (string)$this->kill === '' ? null : (int)$this->kill,
            'death' => (string)$this->death === '' ? null : (int)$this->death,
            'kill_or_assist' => (string)$this->kill_or_assist === '' ? null : (int)$this->kill_or_assist,
            'special' => (string)$this->special === '' ? null : (int)$this->special,
            'my_kill' => (string)$this->my_kill === '' ? null : (int)$this->my_kill,
            'point' => (string)$this->point === '' ? null : (int)$this->point,
            'name' => (string)$this->name === '' ? null : $this->name,
            'species' => $this->species_id !== null ? $this->species?->toJsonArray() : null,
            'gender' => $this->gender_id !== null ? $this->gender?->toJsonArray() : null,
            'fest_title' => $this->fest_title_id !== null
                ? $this->festTitle?->toJsonArray(
                    $this->gender,
                    $battle->my_team_fest_theme_id !== null && $battle->his_team_fest_theme_id !== null
                        ? ($this->is_my_team ? $battle->myTeamFestTheme?->name : $battle->hisTeamFestTheme?->name)
                        : null,
                )
                : null,
            'splatnet_id' => (string)$this->splatnet_id === '' ? null : $this->splatnet_id,
            'top_500' => $this->top_500,
            'icon' => $this->iconUrl,
        ];
    }
}
