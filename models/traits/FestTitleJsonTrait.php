<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\components\helpers\Translator;
use app\models\FestTitle;
use app\models\Gender;

use function array_filter;
use function array_shift;
use function count;

/**
 * Represents FestTitle in the API responses and the API document
 */
#[InjectTo([FestTitle::class])]
trait FestTitleJsonTrait
{
    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(?Gender $gender = null, ?string $theme = null): array
    {
        return [
            'key' => $this->key,
            'name' => (function () use ($gender, $theme): array {
                if ($gender === null) {
                    return Translator::translateToAll('app-fest', $this->name);
                }
                $genders = array_filter($this->festTitleGenders, static fn ($row): bool => $row->gender_id === $gender->id);
                if (count($genders) !== 1) {
                    return Translator::translateToAll('app-fest', $this->name);
                }
                return Translator::translateToAll('app-fest', array_shift($genders)->name, [
                    $theme ?? '***',
                    $theme ?? '***',
                ]);
            })(),
        ];
    }
}
