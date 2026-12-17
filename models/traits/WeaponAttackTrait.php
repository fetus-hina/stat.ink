<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\SplatoonVersion;
use app\models\Weapon;
use app\models\WeaponAttack;

use function array_filter;
use function array_shift;
use function ceil;
use function min;
use function usort;
use function version_compare;

/**
 * Implements what gii does not generate for WeaponAttack
 */
#[InjectTo([WeaponAttack::class])]
trait WeaponAttackTrait
{
    public static function findByWeaponAndVersion(Weapon $weapon, SplatoonVersion $version): ?static
    {
        // 当該ブキのデータを全部取り寄せる(どうせ大した量ではない)
        $list = static::find()
            ->with('version')
            ->andWhere(['{{weapon_attack}}.[[main_weapon_id]]' => $weapon->main_group_id])
            ->all();

        // 指定バージョンより先のバージョンは捨てる
        $list = array_filter($list, static fn ($target): bool => version_compare($target->version->tag, $version->tag, '<='));

        // 新しい順に並び替える
        usort($list, static fn ($a, $b): int => version_compare($b->version->tag, $a->version->tag));

        // 最初の要素が目的の代物
        return $list !== [] ? array_shift($list) : null;
    }

    public function getHitToKill(): float
    {
        return ceil(100 / $this->damage);
    }

    public function getDamageCap(): ?float
    {
        return match ($this->getHitToKill()) {
            1.0 => 999.9,
            2.0 => 99.9,
            3.0 => 49.9,
            4.0 => 33.3,
            5.0 => 24.9,
            default => null,
        };
    }

    public function getVirtualDamage(float|int $ratio): float|int
    {
        return $this->damage * $ratio;
    }

    public function getRealDamage(float|int $ratio): float|int
    {
        $virtual = $this->getVirtualDamage($ratio);
        $limit = 100 / $this->getHitToKill();
        return min($virtual, $limit);
    }
}
