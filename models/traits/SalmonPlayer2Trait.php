<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use Yii;
use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\DeleteResult;
use app\models\ForceBlackout2;
use app\models\SalmonPlayer2;
use app\models\SalmonPlayerBossKill2;
use app\models\SalmonPlayerSpecialUse2;
use app\models\SalmonPlayerWeapon2;
use app\models\Splatnet2UserMap;
use app\models\User;
use yii\db\ActiveQuery;

use function hash;
use function hash_hmac;
use function hex2bin;
use function preg_match;
use function substr;
use function trim;

use const SORT_ASC;
use const SORT_DESC;

/**
 * Implements what gii does not generate for SalmonPlayer2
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
#[InjectTo([SalmonPlayer2::class])]
trait SalmonPlayer2Trait
{
    public bool $top_500 = false; // compat with BattlePlayer2 and used by PlayerName2Widget
    private User|false|null $user = false;

    /**
     * @return ActiveQuery<SalmonPlayerBossKill2>
     */
    public function getBossKills(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerBossKill2::class, ['player_id' => 'id'])
            ->with('boss');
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
}
