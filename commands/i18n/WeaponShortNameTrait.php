<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\i18n;

use DateTimeImmutable;
use DateTimeZone;
use Yii;
use app\components\helpers\GitHelper;
use app\components\helpers\I18n as I18nHelper;
use app\models\Language;
use app\models\SalmonMainWeapon2;
use app\models\SalmonWeapon3;
use app\models\Weapon;
use app\models\Weapon2;
use app\models\Weapon3;
use yii\helpers\Console;

use function array_filter;
use function array_map;
use function array_reduce;
use function file_exists;
use function file_put_contents;
use function implode;
use function sprintf;
use function str_replace;
use function strcasecmp;
use function strcmp;
use function uksort;
use function vsprintf;

use const DIRECTORY_SEPARATOR;
use const SORT_ASC;

trait WeaponShortNameTrait
{
    public function actionShortWeapon(): int
    {
        $locales = Language::find()
            ->standard()
            ->orderBy(['lang' => SORT_ASC])
            ->all();

        if (!$this->checkLocaleDirectories($locales)) {
            $this->stderr("[WeaponShortName] STOP\n", Console::FG_PURPLE);
            return 1;
        }

        if (!$this->createLocales($locales)) {
            $this->stderr("[WeaponShortName] STOP\n", Console::FG_PURPLE);
            return 1;
        }

        $this->stderr("[WeaponShortName] Done\n");
        return 0;
    }

    /**
     * @param Language[] $locales
     */
    private function checkLocaleDirectories(array $locales): bool
    {
        return array_reduce(
            array_map(
                fn (Language $locale): bool => $this->checkLocaleDirectory($locale),
                $locales,
            ),
            static fn (bool $old, bool $new): bool => $old && $new,
            true,
        );
    }

    private function checkLocaleDirectory(Language $locale): bool
    {
        $this->stderr('[WeaponShortName] Checking locale directory for ' . $locale->lang . "\n");

        $directory = $this->getLocaleDirectory($locale);
        if ($directory !== null) {
            return true;
        }

        $this->stderr(
            '[WeaponShortName] Directory does not exist for ' . $locale->lang . "\n",
            Console::FG_PURPLE,
        );
        $this->stderr(
            '[WeaponShortName] Please make a directory or edit $map of ' . "\n" .
            '                  app\commands\i18n\WeaponShortNameTrait::getLocaleDirectory()' . "\n",
            Console::FG_PURPLE,
        );

        return false;
    }

    private function getLocaleDirectory(Language $locale): ?string
    {
        $map = [
            'de-DE' => 'de',
            'en-US' => 'en',
            'es-ES' => 'es',
            'fr-FR' => 'fr',
            'it-IT' => 'it',
            'ja-JP' => 'ja',
            'ko-KR' => 'ko',
            'nl-NL' => 'nl',
            'ru-RU' => 'ru',
        ];

        $path = implode(DIRECTORY_SEPARATOR, [
            Yii::getAlias('@app'),
            'messages',
            $map[$locale->lang] ?? $locale->lang,
        ]);

        if (!file_exists($path)) {
            $this->stderr('[WeaponShortName] path = ' . $path . "\n", Console::FG_YELLOW);
            return null;
        }

        return $path;
    }

    /**
     * @param Language[] $locales
     */
    private function createLocales(array $locales): bool
    {
        return array_reduce(
            array_map(
                fn (Language $locale): bool => $this->createLocale($locale),
                $locales,
            ),
            static fn (bool $old, bool $new): bool => $old && $new,
            true,
        );
    }

    private function createLocale(Language $locale): bool
    {
        $path = implode(DIRECTORY_SEPARATOR, [
            $this->getLocaleDirectory($locale),
            'weapon-short.php',
        ]);

        $this->stderr('[WeaponShortName] Creating ' . $path . "\n");

        $data = [];
        if (file_exists($path)) {
            $data = I18nHelper::loadTranslateTable($path);
        }

        // remove empty data
        $data = array_filter(
            $data,
            static fn (string $value): bool => $value !== '',
        );

        $i18n = Yii::$app->i18n;

        // Splatoon 1
        foreach (Weapon::find()->all() as $weapon) {
            $name = $i18n->translate('app-weapon', $weapon->name, [], $locale->lang);
            if (!isset($data[$name])) {
                $data[$name] = '';
            }
        }

        // Splatoon 2
        foreach (Weapon2::find()->all() as $weapon) {
            $name = $i18n->translate('app-weapon2', $weapon->name, [], $locale->lang);
            if (!isset($data[$name])) {
                $data[$name] = '';
            }
        }

        // Splatoon 3
        foreach (Weapon3::find()->all() as $weapon) {
            $name = $i18n->translate('app-weapon3', $weapon->name, [], $locale->lang);
            if (!isset($data[$name])) {
                $data[$name] = '';
            }
        }

        // Splatoon 2 Salmon Run
        foreach (SalmonMainWeapon2::find()->all() as $weapon) {
            $name = $i18n->translate('app-weapon2', $weapon->name, [], $locale->lang);
            if (!isset($data[$name])) {
                $data[$name] = '';
            }
        }

        // Splatoon 3 Salmon Run
        foreach (SalmonWeapon3::find()->all() as $weapon) {
            $name = $i18n->translate('app-weapon3', $weapon->name, [], $locale->lang);
            if (!isset($data[$name])) {
                $data[$name] = '';
            }
        }

        uksort(
            $data,
            static fn (int|string $a, int|string $b): int => strcasecmp((string)$a, (string)$b) ?: strcmp((string)$a, (string)$b),
        );

        $esc = static fn (string $text): string => str_replace(['\\', "'"], ['\\\\', "\\'"], $text);

        $now = new DateTimeImmutable('now', new DateTimeZone(Yii::$app->timeZone));
        $commitAt = GitHelper::getEarliestCommitTimestamp($path)->setTimezone($now->getTimezone());

        $file = [];
        $file[] = '<?php';
        $file[] = '';
        $file[] = '/**';
        $file[] = vsprintf(' * @copyright Copyright (C) %s AIZAWA Hina', [
            $now->format('Y') === $commitAt->format('Y')
                ? $now->format('Y')
                : sprintf('%s-%s', $commitAt->format('Y'), $now->format('Y')),
        ]);
        $file[] = ' * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT';
        $file[] = ' */';
        $file[] = '';
        $file[] = 'declare(strict_types=1);';
        $file[] = '';
        $file[] = 'return [';
        foreach ($data as $k => $v) {
            $file[] = vsprintf("    '%s' => '%s',", [
                $esc((string)$k),
                $esc($v),
            ]);
        }
        $file[] = '];';

        file_put_contents(
            $path,
            implode("\n", $file) . "\n",
        );

        return true;
    }
}
