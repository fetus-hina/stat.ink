<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use RuntimeException;
use Yii;
use app\attributes\InjectTo;
use app\components\helpers\RandomFilename;
use app\components\helpers\TypeHelper;
use app\models\BattleImage;
use app\models\BattleImage2;
use yii\helpers\Url;

use function file_exists;
use function is_file;
use function preg_last_error_msg;
use function preg_replace;
use function unlink;

/**
 * Implements what gii does not generate for BattleImage2
 *
 * @property-read string $url
 */
#[InjectTo([BattleImage2::class])]
trait BattleImage2Trait
{
    public static function generateFilename(bool $checkDupe = true): string
    {
        while (true) {
            $path = RandomFilename::generate('jpg', 1);
            if ($checkDupe) {
                if (static::findOne(['filename' => $path]) !== null) {
                    continue;
                }
                if (BattleImage::findOne(['filename' => $path]) !== null) {
                    continue;
                }
            }
            return $path;
        }
    }

    public function getUrl(): string
    {
        $path = Yii::getAlias('@imageurl') . '/' . $this->filename;
        return Url::to($path, true);
    }

    private ?string $deleteFilename = null;

    #[Override]
    public function beforeDelete(): bool
    {
        if (!parent::beforeDelete()) {
            return false;
        }
        $this->deleteFilename = $this->filename;
        return true;
    }

    #[Override]
    public function afterDelete(): void
    {
        if (!TypeHelper::isBlank($this->deleteFilename)) {
            $path = Yii::getAlias('@app/web/images') . '/' . $this->deleteFilename;
            foreach (['.jpg', '.lep'] as $ext) {
                $path2 = preg_replace('/\.jpg$/', $ext, $path) ?? throw new RuntimeException(preg_last_error_msg());
                if (file_exists($path2) && is_file($path2)) {
                    unlink($path2);
                }
            }
        }
        parent::afterDelete();
    }
}
