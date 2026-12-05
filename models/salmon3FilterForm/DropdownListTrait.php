<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\salmon3FilterForm;

use Yii;
use app\enums\SalmonLobbyFilter3;
use app\models\BigrunMap3;
use app\models\SalmonMap3;
use app\models\salmon3FilterForm\dropdownList\TermDropdownListTrait;
use yii\helpers\ArrayHelper;

use function vsprintf;

use const SORT_NATURAL;

trait DropdownListTrait
{
    use TermDropdownListTrait;

    /**
     * @return array{array<string, string>, array<string, string>}
     */
    public function getLobbyDropdown(): array
    {
        return [
            ArrayHelper::map(
                SalmonLobbyFilter3::cases(),
                static fn (SalmonLobbyFilter3 $lobby): string => $lobby->value,
                static fn (SalmonLobbyFilter3 $lobby): string => $lobby->label(),
            ),
            [
                'prompt' => Yii::t('app-lobby3', 'Any Lobby'),
            ],
        ];
    }

    /**
     * @return array{array<string, array<string, string>>, array<string, string>}
     */
    public function getMapDropdown(): array
    {
        $maps = [];
        foreach (SalmonMap3::find()->all() as $model) {
            $maps[$model->key] = Yii::t('app-map3', $model->name);
        }

        $bigrunMaps = [];
        foreach (BigrunMap3::find()->all() as $model) {
            $bigrunMaps[$model->key] = Yii::t('app-map3', $model->name);
        }

        return [
            [
                Yii::t('app-salmon3', 'Normal Job') => ArrayHelper::asortStrings($maps, SORT_NATURAL),
                Yii::t('app-salmon3', 'Big Run') => ArrayHelper::asortStrings($bigrunMaps, SORT_NATURAL),
            ],
            [
                'prompt' => Yii::t('app-map3', 'Any Stage'),
            ],
        ];
    }

    /**
     * @return array{array<string, string>, array<string, string>}
     */
    public function getResultDropdown(): array
    {
        return [
            [
                self::RESULT_CLEARED => Yii::t('app-salmon2', 'Cleared'),
                self::RESULT_CLEARED_KING_APPEAR => vsprintf('%s / %s: %s', [
                    Yii::t('app-salmon2', 'Cleared'),
                    Yii::t('app-salmon3', 'King'),
                    Yii::t('app-salmon3', 'Appeared'),
                ]),
                self::RESULT_CLEARED_KING_DEFEAT => vsprintf('%s / %s: %s', [
                    Yii::t('app-salmon2', 'Cleared'),
                    Yii::t('app-salmon3', 'King'),
                    Yii::t('app-salmon3', 'Defeated'),
                ]),
                self::RESULT_CLEARED_KING_FAILED => vsprintf('%s / %s: %s', [
                    Yii::t('app-salmon2', 'Cleared'),
                    Yii::t('app-salmon3', 'King'),
                    Yii::t('app-salmon3', 'Not Defeated'),
                ]),
                self::RESULT_FAILED => Yii::t('app-salmon2', 'Failed'),
                self::RESULT_FAILED_W1 => Yii::t('app-salmon2', 'Failed in wave {waveNumber}', ['waveNumber' => 1]),
                self::RESULT_FAILED_W2 => Yii::t('app-salmon2', 'Failed in wave {waveNumber}', ['waveNumber' => 2]),
                self::RESULT_FAILED_W3 => Yii::t('app-salmon2', 'Failed in wave {waveNumber}', ['waveNumber' => 3]),
                self::RESULT_FAILED_W4 => Yii::t('app-salmon2', 'Failed in wave {waveNumber}', ['waveNumber' => 4]),
                self::RESULT_FAILED_W5 => Yii::t('app-salmon2', 'Failed in wave {waveNumber}', ['waveNumber' => 5]),
            ],
            [
                'prompt' => Yii::t('app-filter', 'Any Result'),
            ],
        ];
    }
}
