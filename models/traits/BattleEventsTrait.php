<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\models\BattleEvents;

use function base64_decode;
use function base64_encode;
use function gzdecode;
use function gzencode;
use function str_starts_with;
use function strlen;
use function substr;

use const FORCE_GZIP;

/**
 * Implements what gii does not generate for BattleEvents
 */
#[InjectTo([BattleEvents::class])]
trait BattleEventsTrait
{
    #[Override]
    public function init(): void
    {
        parent::init();

        $this->on(self::EVENT_AFTER_FIND, $this->decodeEvents(...));
        $this->on(self::EVENT_BEFORE_INSERT, $this->encodeEvents(...));
        $this->on(self::EVENT_BEFORE_UPDATE, $this->encodeEvents(...));
    }

    public function encodeEvents(): void
    {
        if (!str_starts_with($this->events, '[{')) {
            return;
        }
        $compressed = gzencode($this->events, 9, FORCE_GZIP);
        if ($compressed === false) {
            return;
        }

        $encoded = 'gz' . base64_encode($compressed);
        if (strlen($this->events) > strlen($encoded)) {
            $this->events = $encoded;
        }
    }

    public function decodeEvents(): void
    {
        if (str_starts_with($this->events, 'gz')) {
            $binary = TypeHelper::string(base64_decode(substr($this->events, 2), true));
            $this->events = TypeHelper::string(gzdecode($binary));
        }
    }
}
