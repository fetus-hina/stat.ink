<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\ExternalRules;
use app\attributes\InjectTo;
use app\components\helpers\KillRatio;
use app\components\helpers\TypeHelper;
use app\models\BattlePlayer2;
use app\models\ForceBlackout2;
use app\models\Splatnet2UserMap;
use app\models\User;
use yii\db\ActiveQuery;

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
 * Implements what gii does not generate for BattlePlayer2
 *
 * @property-read ForceBlackout2|null $forceBlackout
 * @property-read bool $isForceBlackouted
 * @property-read string $iconUrl
 * @property-read string $anonymizeSeed
 * @property-read bool $isDisconnected
 */
#[InjectTo([BattlePlayer2::class])]
#[ExternalRules(ExternalRules::APPEND, 'rangeRules')]
trait BattlePlayer2Trait
{
    private User|false|null $user = false;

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
     * @return list<array<mixed>>
     */
    private function rangeRules(): array
    {
        return [
            [['level'], 'integer', 'min' => 1, 'max' => 99],
            [['rank_in_team'], 'integer', 'min' => 1, 'max' => 4],
            [['kill', 'death', 'my_kill', 'kill_or_assist', 'special', 'point'], 'integer', 'min' => 0],
        ];
    }
}
