<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use Exception;
use NoDiscard;
use RuntimeException;
use Throwable;
use Yii;

use function chmod;
use function dirname;
use function escapeshellarg;
use function file_exists;
use function filesize;
use function imagealphablending;
use function imagecopyresampled;
use function imagecreatefromstring;
use function imagecreatetruecolor;
use function imagefill;
use function imagefilledrectangle;
use function imagepng;
use function imagesx;
use function imagesy;
use function in_array;
use function is_array;
use function is_executable;
use function is_file;
use function max;
use function min;
use function mkdir;
use function preg_last_error_msg;
use function preg_replace;
use function round;
use function sprintf;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

use const PNG_ALL_FILTERS;
use const PNG_NO_FILTER;

final class ImageConverter
{
    public const int OUT_WIDTH = 1280;
    public const int OUT_HEIGHT = 720;
    public const int JPEG_QUALITY = 85;

    /**
     * @param array<int>|false $blackoutPosList
     */
    public static function convert(
        string|false $binary,
        string $outPathJpeg,
        array|false $blackoutPosList = false,
        ?string $outPathArchivePng = null,
    ): bool {
        if ($binary === false) {
            return false;
        }

        if (!is_array($blackoutPosList)) {
            $blackoutPosList = [];
        }
        if (($tmpName = self::convertImpl($binary, $blackoutPosList)) === false) {
            return false;
        }
        $leptonMode = Yii::$app->params['lepton']['mode'] ?? 'none';
        if (!self::copyJpeg($tmpName->get(), $outPathJpeg)) {
            if (file_exists($outPathJpeg)) {
                unlink($outPathJpeg);
            }
            return false;
        }
        if ($leptonMode === 'both' || $leptonMode === 'only') {
            if (self::copyLepton($outPathJpeg)) {
                if ($leptonMode === 'only') {
                    if (file_exists($outPathJpeg)) {
                        unlink($outPathJpeg);
                    }
                }
            }
        }
        if ($outPathArchivePng !== null) {
            // phpcs:ignore Generic.PHP.NoSilencedErrors -- broken image data warns; the result tells it
            $in = @imagecreatefromstring($binary);
            if ($in !== false) {
                self::mkdir(dirname($outPathArchivePng));
                imagepng($in, $outPathArchivePng, 3, PNG_NO_FILTER);
            }
        }
        return true;
    }

    /**
     * @param array<int> $blackoutPosList
     * @return Resource<string>|false
     */
    #[NoDiscard('the returned Resource undoes its work when it is dropped')]
    protected static function convertImpl(string $binary, array $blackoutPosList): Resource|false
    {
        try {
            // phpcs:ignore Generic.PHP.NoSilencedErrors -- broken image data warns; the result tells it
            $in = @imagecreatefromstring($binary);
            if ($in === false) {
                throw new Exception();
            }
            $inW = imagesx($in);
            $inH = imagesy($in);
            if ($inW < 100 || $inH < 100) {
                throw new Exception();
            }

            if ($inW > self::OUT_WIDTH || $inH > self::OUT_HEIGHT) {
                $scale = min(self::OUT_WIDTH / $inW, self::OUT_HEIGHT / $inH);
                $cpW = (int)round($inW * $scale);
                $cpH = (int)round($inH * $scale);
                $canvasW = self::OUT_WIDTH;
                $canvasH = self::OUT_HEIGHT;
            } else {
                $cpW = $inW;
                $cpH = $inH;
                $canvasW = max($inW, (int)round($inH * 16 / 9));
                $canvasH = max($inH, (int)round($inW * 9 / 16));
            }
            $cpX = (int)round($canvasW / 2 - $cpW / 2);
            $cpY = (int)round($canvasH / 2 - $cpH / 2);
            $out = imagecreatetruecolor($canvasW, $canvasH);
            if (!$out) {
                throw new Exception();
            }
            imagealphablending($out, false);
            imagefill($out, 0, 0, 0xffffff);
            imagealphablending($out, true);
            imagecopyresampled(
                $out,
                $in,
                $cpX,
                $cpY,
                0,
                0,
                $cpW,
                $cpH,
                $inW,
                $inH,
            );
            unset($in);
            if ($blackoutPosList !== []) {
                for ($i = 0; $i < 8; ++$i) {
                    if (!in_array($i + 1, $blackoutPosList, true)) {
                        continue;
                    }

                    $y = ($i < 4 ? 100 : 430) + (($i % 4) * 66);
                    imagefilledrectangle(
                        $out,
                        812, //x1
                        $y,
                        812 + 172,
                        $y + 38,
                        0x000000,
                    );
                }
            }
            $tmpPath = tempnam(sys_get_temp_dir(), 'statink-');
            if ($tmpPath === false) {
                return false;
            }
            $tmpName = new Resource($tmpPath, 'unlink');
            imagepng($out, $tmpPath, 9, PNG_ALL_FILTERS);
            return $tmpName;
        } catch (Throwable $e) {
        }
        return false;
    }

    protected static function copyJpeg(string $inPath, string $outPath): bool
    {
        self::mkdir(dirname($outPath));
        $cmdlines = [
            sprintf(
                '/usr/bin/env %s %s -quality %d %s',
                escapeshellarg('convert'),
                escapeshellarg($inPath),
                self::JPEG_QUALITY,
                escapeshellarg($outPath),
            ),
            sprintf(
                '/usr/bin/env %s --quiet --strip-all %s',
                escapeshellarg('jpegoptim'),
                escapeshellarg($outPath),
            ),
        ];
        foreach ($cmdlines as $cmdline) {
            if (!ShellCommand::run($cmdline)->isSuccessful()) {
                if (file_exists($outPath)) {
                    unlink($outPath);
                }
                return false;
            }
        }
        return true;
    }

    protected static function copyLepton(string $jpegPath): bool
    {
        $binPath = TypeHelper::stringOrEmpty(Yii::$app->params['lepton']['bin'] ?? null);
        if ($binPath === '' || !file_exists($binPath) || !is_executable($binPath)) {
            return false;
        }

        $leptonPath = preg_replace('/\.jpg$/', '.lep', $jpegPath) ?? throw new RuntimeException(preg_last_error_msg());
        self::mkdir(dirname($leptonPath));
        $cmdline = sprintf(
            '/usr/bin/env %s %s %s',
            escapeshellarg($binPath),
            escapeshellarg($jpegPath),
            escapeshellarg($leptonPath),
        );
        if (!ShellCommand::run($cmdline)->isSuccessful() || !is_file($leptonPath) || filesize($leptonPath) < 100) {
            if (file_exists($leptonPath)) {
                unlink($leptonPath);
            }
            return false;
        }
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- chmod() warns when it cannot change the mode, which is not worth failing for
        @chmod($leptonPath, 0644);
        return true;
    }

    private static function mkdir(string $dir): void
    {
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}
