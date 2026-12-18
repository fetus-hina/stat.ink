<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use yii\base\Behavior;
use yii\base\Component;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function base64_decode;
use function base64_encode;
use function gzdecode;
use function gzencode;
use function is_string;
use function str_starts_with;
use function strlen;
use function substr;

use const FORCE_GZIP;

final class CompressBehavior extends Behavior
{
    public const string PREFIX_PLAIN = '[{';
    public const string PREFIX_GZIP = 'gz';

    public string $attribute;

    /**
     * @return array<string, callable|string>
     */
    #[Override]
    public function events(): array
    {
        return [
            ActiveRecord::EVENT_AFTER_FIND => 'decompress',
            ActiveRecord::EVENT_BEFORE_INSERT => 'compress',
            ActiveRecord::EVENT_BEFORE_UPDATE => 'compress',
        ];
    }

    public function compress(): void
    {
        $owner = TypeHelper::instanceOf($this->owner, Component::class);
        $attribute = $this->attribute;
        $plain = ArrayHelper::getValue($owner, $attribute);
        if (!is_string($plain) || !str_starts_with($plain, static::PREFIX_PLAIN)) {
            return;
        }
        $gz = $this->compressGzip($plain);
        if ($gz === null) {
            // 圧縮失敗
            return;
        }
        if (strlen($gz) >= strlen($plain)) {
            // 圧縮率悪い
            return;
        }
        Yii::configure($owner, [$attribute => $gz]);
    }

    public function decompress(): void
    {
        $owner = TypeHelper::instanceOf($this->owner, Component::class);
        $attribute = $this->attribute;
        $compressed = ArrayHelper::getValue($owner, $attribute);
        if (!is_string($compressed) || !str_starts_with($compressed, static::PREFIX_GZIP)) {
            return;
        }

        $value = $this->decompressGzip($compressed);
        if ($value !== null) {
            Yii::configure($owner, [$attribute => $value]);
        }
    }

    protected function compressGzip(string $plain): ?string
    {
        $compressed = gzencode($plain, 9, FORCE_GZIP);
        if ($compressed === false) {
            return null;
        }
        return static::PREFIX_GZIP . base64_encode($compressed);
    }

    protected function decompressGzip(string $compressed): ?string
    {
        $compressed = base64_decode(substr($compressed, 2), true);
        if ($compressed === false) {
            return null;
        }
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- a broken gzip body warns; the result tells it
        $decoded = @gzdecode($compressed);
        if ($decoded === false) {
            return null;
        }
        return $decoded;
    }
}
