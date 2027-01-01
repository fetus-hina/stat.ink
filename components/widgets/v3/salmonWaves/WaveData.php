<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\v3\salmonWaves;

use app\models\SalmonEvent3;
use app\models\SalmonKing3;
use app\models\SalmonSpecialUse3;
use app\models\SalmonWaterLevel2;

use function array_map;
use function array_slice;
use function array_sum;

/**
 * A wave of a Salmon Run job of Splatoon 3, as SalmonWaves shows it
 */
final readonly class WaveData
{
    /**
     * @param bool|null $result true when cleared, false when failed, null when not played or unknown
     * @param SalmonKing3|null $king the King Salmonid of the XTRAWAVE
     * @param int|null $quota null for the XTRAWAVE
     * @param int|null $deliv null for the XTRAWAVE
     * @param numeric-string|null $danger the hazard level, only for Eggstra Work
     * @param list<SalmonSpecialUse3> $specials
     */
    public function __construct(
        public ?bool $result,
        public ?SalmonEvent3 $event,
        public ?SalmonKing3 $king,
        public ?SalmonWaterLevel2 $tide,
        public ?int $quota,
        public ?int $deliv,
        public ?int $apper,
        public ?string $danger,
        public array $specials,
    ) {
    }

    /**
     * Returns whether the wave was cleared
     *
     * The wave after the last cleared one failed, and the waves after it were not played. The XTRAWAVE
     * (wave 4 of a normal job) has its own result.
     *
     * @return bool|null null when the wave was not played, or when it is not known
     */
    public static function resultOf(
        bool $isEggstraWork,
        ?int $clearWaves,
        ?bool $clearExtra,
        int $waveNumber,
    ): ?bool {
        return match (true) {
            $clearWaves === null => null,
            !$isEggstraWork && $waveNumber === 4 => $clearWaves >= 3 ? $clearExtra : null,
            $clearWaves >= $waveNumber => true,
            $clearWaves + 1 === $waveNumber => false,
            default => null,
        };
    }

    /**
     * Returns the golden eggs delivered in the waves, counting an unknown wave as none
     *
     * @param list<self> $waves
     */
    public static function totalDelivered(array $waves): int
    {
        return array_sum(array_map(static fn (self $wave): int => $wave->deliv ?? 0, $waves));
    }

    /**
     * Returns the golden eggs that appeared in the first 3 waves, without the XTRAWAVE
     *
     * @param list<self> $waves
     */
    public static function totalAppearances(array $waves): int
    {
        return array_sum(array_map(static fn (self $wave): int => $wave->apper ?? 0, array_slice($waves, 0, 3)));
    }
}
