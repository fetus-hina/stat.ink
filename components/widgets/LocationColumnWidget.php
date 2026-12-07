<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use GeoIp2\Model\City;
use GeoIp2\Record\AbstractNamedRecord;
use Override;
use Throwable;
use Yii;
use app\components\GeoIP;
use app\components\helpers\TypeHelper;
use statink\yii2\jdenticon\Jdenticon;
use yii\base\Widget;
use yii\helpers\Html;

use function array_filter;
use function array_map;
use function hash;
use function implode;
use function str_contains;
use function strtolower;

final class LocationColumnWidget extends Widget
{
    public GeoIP $geoip;
    private City|false|null $cityInfo = false;

    public ?string $remoteAddr = null;
    public ?string $remoteAddrMasked = null;
    public ?string $remoteHost = null;

    #[Override]
    public function init(): void
    {
        parent::init();
        if (!isset($this->geoip)) {
            $this->geoip = Yii::$app->geoip;
        }
    }

    #[Override]
    public function run(): string
    {
        return Html::tag(
            'div',
            implode('', [
                $this->renderJdenticon(),
                $this->renderTexts(),
            ]),
            [
                'id' => $this->id,
                'class' => [
                    'd-flex',
                ],
            ],
        );
    }

    protected function renderJdenticon(): string
    {
        return Jdenticon::widget([
            'hash' => $this->getJdenticonHash(),
            'params' => [
                'style' => [
                    'width' => '2em',
                    'height' => '2em',
                    'flex' => '0 0 2em',
                ],
            ],
        ]);
    }

    protected function getJdenticonHash(): string
    {
        return hash(
            'sha256',
            !TypeHelper::isBlank($this->remoteAddrMasked)
                ? $this->remoteAddrMasked
                : $this->remoteAddr ?? '',
        );
    }

    protected function renderTexts(): string
    {
        return Html::tag(
            'div',
            implode('', array_map(
                static fn (string $html): string => Html::tag('div', $html),
                array_filter([
                    $this->renderLocation(),
                    $this->renderIpAddress(),
                ], static fn (mixed $v): bool => !TypeHelper::isBlank($v)),
            )),
            [
                'style' => [
                    'flex' => '1 1 auto',
                ],
            ],
        );
    }

    protected function renderLocation(): ?string
    {
        if (TypeHelper::isBlank($this->remoteAddr)) {
            return null;
        }

        try {
            $city = $this->getCityInfo();
            if ($city === null) {
                return null;
            }

            return implode(' ', array_filter([
                $this->renderLocationText($city),
                $this->renderLocationIcon($city),
            ], static fn (mixed $v): bool => !TypeHelper::isBlank($v)));
        } catch (Throwable $e) {
            return null;
        }
    }

    protected function renderLocationText(City $city): string
    {
        $get = function (?AbstractNamedRecord $obj): ?string {
            if ($obj === null) {
                return null;
            }

            $lang = $this->geoip->lang;
            return $obj->names[$lang] ?? $obj->name;
        };

        return Html::encode(implode(', ', array_filter([
            $get($city->city),
            $get($city->mostSpecificSubdivision),
            $get($city->country),
        ], static fn (mixed $v): bool => !TypeHelper::isBlank($v))));
    }

    protected function renderLocationIcon(City $city): ?string
    {
        $isoCode = $city->country->isoCode;
        if ($isoCode === null) {
            return null;
        }

        return (string)($isoCode |> strtolower(...) |> FlagIcon::fg(...));
    }

    protected function renderIpAddress(): ?string
    {
        if (TypeHelper::isBlank($this->remoteAddr)) {
            return null;
        }

        if (!TypeHelper::isBlank($this->remoteHost)) {
            return Html::tag(
                'span',
                $this->remoteHost |> strtolower(...) |> Html::encode(...),
                ['title' => $this->remoteAddr, 'class' => 'auto-tooltip'],
            );
        }

        if (str_contains($this->remoteAddr, ':') && !TypeHelper::isBlank($this->remoteAddrMasked)) {
            return Html::tag(
                'span',
                $this->remoteAddrMasked |> strtolower(...) |> Html::encode(...),
                ['title' => $this->remoteAddr, 'class' => 'auto-tooltip'],
            );
        }

        return Html::tag('span', Html::encode($this->remoteAddr));
    }

    private function getCityInfo(): ?City
    {
        if ($this->cityInfo === false) {
            try {
                $cityInfo = $this->remoteAddr !== null ? $this->geoip->city($this->remoteAddr) : null;
            } catch (Throwable $e) {
                $cityInfo = null;
            }

            $this->cityInfo = $cityInfo;
            return $cityInfo;
        }

        return $this->cityInfo;
    }
}
