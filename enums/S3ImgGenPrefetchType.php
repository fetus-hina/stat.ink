<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

/**
 * What S3ImgGenPrefetchJob prefetches the images of; the values are kept in the jobs in the queue
 */
enum S3ImgGenPrefetchType: string
{
    case Battle = 'battle';
    case Salmon = 'salmon';

    /**
     * Returns the first part of the path of the images on s3-img-gen
     */
    public function urlPath(): string
    {
        return match ($this) {
            self::Battle => 'results',
            self::Salmon => 'salmon',
        };
    }
}
