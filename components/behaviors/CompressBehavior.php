<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

namespace app\components\behaviors;

use Override;
use yii\base\Behavior;
use yii\db\ActiveRecord;

use function base64_decode;
use function base64_encode;
use function gzdecode;
use function gzencode;
use function strlen;
use function substr;

use const FORCE_GZIP;

class CompressBehavior extends Behavior
{
    public const string PREFIX_PLAIN = '[{';
    public const string PREFIX_GZIP = 'gz';

    public ?string $attribute = null;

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
        $attribute = $this->attribute;
        if (substr($this->owner->$attribute, 0, 2) !== static::PREFIX_PLAIN) {
            return;
        }
        $gz = $this->compressGzip($this->owner->$attribute);
        if ($gz === null) {
            // 圧縮失敗
            return;
        }
        if (strlen($gz) >= strlen($this->owner->$attribute)) {
            // 圧縮率悪い
            return;
        }
        $this->owner->$attribute = $gz;
    }

    public function decompress(): void
    {
        $attribute = $this->attribute;
        switch (substr($this->owner->$attribute, 0, 2)) {
            case static::PREFIX_PLAIN:
            default:
                return;

            case static::PREFIX_GZIP:
                $value = $this->decompressGzip($this->owner->$attribute);
                if ($value !== null) {
                    $this->owner->$attribute = $value;
                }
                return;
        }
    }

    protected function compressGzip(string $plain): ?string
    {
        $compressed = @gzencode($plain, 9, FORCE_GZIP);
        if ($compressed === false) {
            return null;
        }
        return static::PREFIX_GZIP . base64_encode($compressed);
    }

    protected function decompressGzip(string $compressed): ?string
    {
        $compressed = @base64_decode(substr($compressed, 2), true);
        if ($compressed === false) {
            return null;
        }
        $decoded = @gzdecode($compressed);
        if ($decoded === false) {
            return null;
        }
        return $decoded;
    }
}
