<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use app\attributes\InjectTo;
use app\components\helpers\db\TimestampRange;
use app\models\Splatfest2;

use function preg_last_error_msg;
use function preg_replace;
use function strtolower;
use function substr;
use function trim;
use function vsprintf;

/**
 * Implements what gii does not generate for Splatfest2
 *
 * @property-read DateTimeImmutable $beginTime
 * @property-read DateTimeImmutable $endTime
 * @property-read DateTimeImmutable $queryBeginTime
 * @property-read DateTimeImmutable $queryEndTime
 * @property-read string $permaID
 */
#[InjectTo([Splatfest2::class])]
trait Splatfest2Trait
{
    private ?TimestampRange $termCache = null;

    private ?TimestampRange $queryTermCache = null;

    public function getBeginTime(): DateTimeImmutable
    {
        return $this->term()->lower;
    }

    public function getEndTime(): DateTimeImmutable
    {
        return $this->term()->upper;
    }

    public function getQueryBeginTime(): DateTimeImmutable
    {
        return $this->queryTerm()->lower;
    }

    public function getQueryEndTime(): DateTimeImmutable
    {
        return $this->queryTerm()->upper;
    }

    public function getPermaID(): string
    {
        return vsprintf('fest-%s-%s-%s', [
            $this->beginTime->setTimezone(new DateTimeZone('Etc/UTC'))->format('Y.m.d'),
            substr(preg_replace('/[^\w]+/', '_', $this->name_a |> strtolower(...) |> trim(...))
                ?? throw new RuntimeException(preg_last_error_msg()), 0, 15),
            substr(preg_replace('/[^\w]+/', '_', $this->name_b |> strtolower(...) |> trim(...))
                ?? throw new RuntimeException(preg_last_error_msg()), 0, 15),
        ]);
    }

    private function term(): TimestampRange
    {
        return $this->termCache ??= TimestampRange::fromPgsql($this->term);
    }

    private function queryTerm(): TimestampRange
    {
        return $this->queryTermCache ??= TimestampRange::fromPgsql($this->query_term);
    }
}
