<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use Yii;
use app\assets\LanguageDialogAsset;
use app\assets\TimezoneDialogAsset;
use app\models\Country;
use app\models\Language;
use app\models\Timezone;
use yii\base\Widget;
use yii\helpers\Html;

use function array_map;
use function implode;
use function strtolower;
use function vsprintf;

final class IndexI18nButtons extends Widget
{
    #[Override]
    public function run(): string
    {
        return Html::tag(
            'div',
            $this->renderButtons(),
            ['class' => [
                'd-inline-block',
                'mb-2',
            ],
            ],
        );
    }

    public function renderButtons(): string
    {
        return implode('', [
            $this->renderLanguageButton(),
            $this->renderTimezoneButton(),
        ]);
    }

    public function renderLanguageButton(): string
    {
        LanguageDialogAsset::register($this->view);

        $lang = Language::findOne([
            'lang' => Yii::$app->getLocale(),
        ]);
        return $this->renderButton(
            '#language-dialog',
            Icon::language(),
            $lang !== null
                ? [
                    $this->flagIcon(strtolower($lang->getCountryCode())),
                ]
                : [],
            $lang !== null
                ? (
                    $lang->getLanguageCode() === 'en'
                        ? Html::encode($lang->name)
                        : vsprintf('%s / %s', [
                            Html::encode($lang->name),
                            Html::tag('small', Html::encode($lang->name_en)),
                        ])
                )
                : Html::encode('Language'),
            'Language',
        );
    }

    public function renderTimezoneButton(): string
    {
        TimezoneDialogAsset::register($this->view);

        $tz = Timezone::findOne([
            'identifier' => Yii::$app->timeZone,
        ]);
        return $this->renderButton(
            '#timezone-dialog',
            Icon::timezone(),
            $tz !== null
                ? array_map(
                    static fn (Country $country): string => (string)FlagIcon::fg($country->key),
                    $tz->sortedCountries,
                )
                : [],
            $tz !== null
                ? Html::encode(Yii::t('app-tz', $tz->name))
                : Html::encode(Yii::t('app', 'Time Zone')),
            Yii::t('app', 'Time Zone'),
        );
    }

    /**
     * @param string[] $countries
     */
    private function renderButton(
        string $target,
        string $icon,
        array $countries,
        string $html,
        string $popup,
    ): string {
        return Html::button(
            implode(' ', [
                Html::tag(
                    'span',
                    implode(' ', [
                        $icon,
                        implode(' ', $countries),
                        $html,
                    ]),
                    ['class' => 'mr-1'],
                ),
                Icon::caretDown(),
            ]),
            [
                'class' => [
                    'btn',
                    'btn-block',
                    'btn-default',
                    'btn-sm',
                    'd-flex',
                    'justify-content-between',
                    'align-items-center',
                    'auto-tooltip',
                ],
                'data' => [
                    'toggle' => 'modal',
                    'target' => $target,
                ],
                'aria-role' => 'button',
                'aria-hidden' => 'true',
                'title' => $popup,
            ],
        );
    }

    private function flagIcon(string $countryCode): string
    {
        return match ($countryCode) {
            'gb' => implode(' ', [
                (string)FlagIcon::fg('gb'),
                (string)FlagIcon::fg('au'),
            ]),
            'tw' => implode(' ', [
                (string)FlagIcon::fg('tw'),
                (string)FlagIcon::fg('hk'),
            ]),
            default => (string)FlagIcon::fg($countryCode),
        };
    }
}
