<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use DateTimeImmutable;
use app\models\Agent;
use app\models\Battle;
use app\models\IkalogVersion as ARIkalogVersion;

use function in_array;
use function preg_match;

final class IkalogVersion
{
    public const string V2_7_0_MINIMUM_REVISION = '16bb777';
    public const string V2_8_0_MINIMUM_REVISION = '579408a';

    public static function isOutdated(Battle $battle): bool
    {
        $agent = $battle->agent;
        if ($agent === null || !static::isIkaLog($agent)) {
            return false;
        }

        $gitRevision = static::extractGitRevision($agent);
        if ($gitRevision === null) {
            return false;
        }

        // とりあえず目の前で必要なこととして、
        // v2.7.0/v2.8.0 のバトルでそのバージョンに非対応のクライアントを使っていれば怒る
        $gameVersion = $battle->splatoonVersion;
        if ($gameVersion === null) {
            return false;
        }
        if (!in_array($gameVersion->tag, ['2.7.0', '2.8.0'], true)) {
            return false;
        }

        $agentRevision = ARIkalogVersion::findOneByRevision($gitRevision);
        if ($agentRevision === null) {
            return false;
        }

        // The tag is 2.7.0 or 2.8.0, as checked above
        $minimumRevision = ARIkalogVersion::findOneByRevision(
            $gameVersion->tag === '2.7.0'
                ? self::V2_7_0_MINIMUM_REVISION
                : self::V2_8_0_MINIMUM_REVISION,
        );
        if ($minimumRevision === null) {
            return false;
        }

        return new DateTimeImmutable($agentRevision->at) < new DateTimeImmutable($minimumRevision->at);
    }

    public static function isIkaLog(Agent $agent): bool
    {
        return $agent->name === 'IkaLog' || $agent->name === 'TakoLog';
    }

    public static function extractGitRevision(Agent $agent): ?string
    {
        if (!static::isIkaLog($agent)) {
            return null;
        }

        if (preg_match('/^([0-9a-f]{7,})/', $agent->version, $match) !== 1) {
            return null;
        }

        return $match[1];
    }
}
