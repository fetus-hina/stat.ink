<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\battle3FilterForm\dropdownList;

use Yii;
use app\components\helpers\Season3Helper;
use app\models\Battle3FilterForm;

use function array_merge;
use function sprintf;

trait TermDropdownListTrait
{
    /**
     * @return array{array<string, string|array<string, string>>, array<string, string>}
     */
    public function getTermDropdown(): array
    {
        return [
            array_merge(
                $this->getPeriodDropdown(),
                $this->getDateDropdown(),
                $this->getTermSeasonDropdown(),
                $this->getSpecifyDropdown(),
            ),
            ['prompt' => Yii::t('app', 'Any Time')],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function getPeriodDropdown(): array
    {
        return [
            'this-period' => Yii::t('app-filter', 'Current Period'),
            'last-period' => Yii::t('app-filter', 'Previous Period'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function getDateDropdown(): array
    {
        return [
            '24h' => Yii::t('app-filter', 'Last 24 Hours'),
            'today' => Yii::t('app-filter', 'Today'),
            'yesterday' => Yii::t('app-filter', 'Yesterday'),
        ];
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function getTermSeasonDropdown(): array
    {
        $seasons = [];
        foreach (Season3Helper::getSeasons() as $m) {
            $seasons[sprintf('%s%s', Battle3FilterForm::PREFIX_TERM_SEASON, $m->key)] = Yii::t('app-season3', $m->name);
        }

        return [
            Yii::t('app', 'Season') => $seasons,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function getSpecifyDropdown(): array
    {
        return [
            'term' => Yii::t('app-filter', 'Specify Period'),
        ];
    }
}
