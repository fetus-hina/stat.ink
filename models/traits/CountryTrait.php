<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Country;

use function ord;
use function strlen;
use function strtoupper;
use function substr;

/**
 * Implements what gii does not generate for Country
 *
 * @property-read int[]|null $regionalIndicatorSymbols
 */
#[InjectTo([Country::class])]
trait CountryTrait
{
    /**
     * @return int[]|null
     */
    public function getRegionalIndicatorSymbols(): ?array
    {
        if (strlen($this->key) !== 2) {
            return null;
        }

        $results = [];
        for ($i = 0; $i < 2; ++$i) {
            $c = strtoupper(substr($this->key, $i, 1));
            if ($c < 'A' || $c > 'Z') {
                return null;
            }
            $results[] = 0x1f1e6 + ord($c) - ord('A');
        }
        return $results;
    }
}
