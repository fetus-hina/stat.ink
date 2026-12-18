<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\web;

use IntlDateFormatter;
use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\helpers\UserLanguage;
use app\components\helpers\UserTimeZone;
use app\models\User;
use yii\helpers\IpHelper;
use yii\web\Application as Base;
use yii\web\Cookie;
use yii\web\ForbiddenHttpException;

use function extension_loaded;
use function file_exists;
use function implode;
use function preg_match;
use function rtrim;
use function str_replace;
use function strpos;
use function substr;
use function time;
use function vsprintf;

use const PHP_INT_MAX;

/**
 * @extends Base<User>
 * @property-read string|null $localeCalendar
 */
final class Application extends Base
{
    private ?string $locale = null;

    #[Override]
    public function init(): void
    {
        parent::init();

        $this->initLanguage();
        $this->initTimezone();
        $this->restrictDevIP();
    }

    public function setLocale(string $locale): self
    {
        $atPos = strpos($locale, '@');
        $additional = $atPos === false
            ? ''
            : substr($locale, $atPos + 1);
        $this->locale = $locale;
        Yii::$app->language = substr($locale, 0, $atPos === false ? PHP_INT_MAX : $atPos);
        Yii::$app->formatter->locale = rtrim(implode('@', [
            str_replace('-', '_', Yii::$app->language),
            $additional,
        ]), '@');
        Yii::$app->formatter->calendar = strpos($additional, 'calendar=') !== false
            ? IntlDateFormatter::TRADITIONAL
            : IntlDateFormatter::GREGORIAN;
        $sep = $this->getNumericSeparators();
        Yii::$app->formatter->decimalSeparator = $sep['decimal'];
        Yii::$app->formatter->thousandSeparator = $sep['thousand'];

        Yii::info('Language/Locale updated: ' . implode(', ', [
            'app.language=' . Yii::$app->language,
            'app.locale=' . $this->locale,
            'fmt.locale=' . Yii::$app->formatter->locale,
            'fmt.calendar=' . (
                Yii::$app->formatter->calendar === IntlDateFormatter::TRADITIONAL
                    ? 'TRADITIONAL'
                    : 'GREGORIAN'
            ),
            'fmt.numeric=' . vsprintf('1%s234%s5', [
                Yii::$app->formatter->thousandSeparator,
                Yii::$app->formatter->decimalSeparator,
            ]),
        ]), __METHOD__);

        return $this;
    }

    public function getLocale(): string
    {
        return TypeHelper::nonEmptyStringOrNull($this->locale) ?? Yii::$app->language;
    }

    public function getLocaleCalendar(): ?string
    {
        if (strpos($this->locale ?? '', 'calendar=') !== false) {
            if (preg_match('/^.*?calendar=(\w+).*$/', $this->locale ?? '', $match) === 1) {
                return $match[1];
            }
        }

        return null;
    }

    protected function initLanguage(): void
    {
        $lang = UserLanguage::guess();
        if ($lang !== null) {
            Yii::$app->language = $lang->getLanguageId();
            Yii::$app->setLocale($lang->lang);
            Yii::$app->response->cookies->add(new Cookie([
                'expire' => time() + 86400 * 366,
                'httpOnly' => true,
                'name' => UserLanguage::COOKIE_KEY,
                'sameSite' => Cookie::SAME_SITE_LAX,
                'value' => $lang->lang,
            ]));
        }
    }

    protected function initTimezone(): void
    {
        $tz = UserTimeZone::guess();
        if ($tz !== null) {
            Yii::$app->setTimeZone($tz->identifier);
            Yii::$app->formatter->timeZone = $tz->identifier;
            Yii::$app->response->cookies->add(new Cookie([
                'expire' => time() + 86400 * 366,
                'httpOnly' => true,
                'name' => UserTimeZone::COOKIE_KEY,
                'sameSite' => Cookie::SAME_SITE_LAX,
                'value' => $tz->identifier,
            ]));
        }
    }

    /** @return array<string, string> */
    private function getNumericSeparators(): array
    {
        if (extension_loaded('intl')) {
            $v = Yii::$app->formatter->asDecimal(1234.5, 1);
            if (preg_match('/^1(.)?234(.)5$/', $v, $match) === 1) {
                return [
                    'decimal' => $match[2],
                    'thousand' => $match[1],
                ];
            }
        }

        return [
            'decimal' => '.',
            'thousand' => ',',
        ];
    }

    private function restrictDevIP(): void
    {
        if (!YII_ENV_DEV) {
            return;
        }

        $ipAddr = Yii::$app->request->userIP;
        $confPath = Yii::getAlias('@app/config/debug-ips.php');
        if (TypeHelper::isBlank($ipAddr) || $confPath === '' || !file_exists($confPath)) {
            return;
        }

        foreach (TypeHelper::array(require $confPath) as $debugIP) {
            if (IpHelper::inRange($ipAddr, TypeHelper::string($debugIP))) {
                // OK
                return;
            }
        }

        throw new ForbiddenHttpException('Forbidden');
    }
}
