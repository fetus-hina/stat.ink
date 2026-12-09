<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\i18n;

use DateTimeImmutable;
use DateTimeZone;
use app\components\helpers\I18n as I18nHelper;
use app\models\Gear2;

use function array_filter;
use function dirname;
use function file_put_contents;
use function implode;
use function str_replace;
use function strcmp;
use function uksort;
use function vsprintf;

use const DIRECTORY_SEPARATOR;

trait GearNameTrait
{
    public function actionJapaneseGear2(): int
    {
        $path = implode(DIRECTORY_SEPARATOR, [
            dirname(dirname(__DIR__)),
            'messages',
            'ja',
            'gear2.php',
        ]);

        $this->stderr('[JapaneseGear2] Updating ' . $path . "\n");
        $data = I18nHelper::loadTranslateTable($path);

        // remove empty data
        $data = array_filter(
            $data,
            static fn (string $value): bool => $value !== '',
        );

        $changed = false;
        foreach (Gear2::find()->all() as $gear) {
            $name = $gear->name;
            if (!isset($data[$name])) {
                $data[$name] = '';
                $changed = true;
            }
        }

        if (!$changed) {
            $this->stderr('[JapaneseGear2] SKIP' . "\n");
            return 0;
        }

        uksort($data, static fn (int|string $a, int|string $b): int => strcmp($a . "'", $b . "'"));

        $esc = static fn (string $text): string => str_replace(['\\', "'"], ['\\\\', "\\'"], $text);

        $file = [];
        $file[] = '<?php';
        $file[] = '';
        $file[] = '/**';
        $year = new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo'))->format('Y');
        $file[] = ' * @copyright Copyright (C) 2015-' . $year . ' AIZAWA Hina';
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

        return 0;
    }
}
