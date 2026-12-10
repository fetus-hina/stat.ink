<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\userStatReport;

use DateTimeImmutable;
use DateTimeZone;
use TypeError;
use Yii;
use app\components\helpers\TypeHelper;
use yii\helpers\ArrayHelper;

/**
 * The battles of a day with a lobby, a mode, a stage and a weapon
 *
 * The property names are those the view reads as the attributes of the grid.
 */
final readonly class ReportRow
{
    /**
     * @param DateTimeImmutable $date The start of the day
     * @param string $lobby_name The translated name
     * @param string $rule_name The translated name
     * @param string $map_name The translated name
     * @param string $weapon_name The translated name
     */
    public function __construct(
        public DateTimeImmutable $date,
        public int $lobby_id,
        public string $lobby_key,
        public string $lobby_name,
        public string $rule_key,
        public string $rule_name,
        public string $map_key,
        public string $map_name,
        public string $weapon_key,
        public string $weapon_name,
        public int $battles,
        public int $wins,
        public int $kill,
        public int $death,
    ) {
    }

    /**
     * Builds a row from a result row of the query, translating the names
     *
     * @param array<mixed> $row
     * @param DateTimeZone $tz The time zone of the date column
     * @throws TypeError
     */
    public static function fromRow(array $row, DateTimeZone $tz): self
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', TypeHelper::string($row['date']), $tz);
        if ($date === false || $date->format('Y-m-d') !== $row['date']) {
            throw new TypeError('The date is not in the Y-m-d format');
        }

        return new self(
            date: $date,
            lobby_id: TypeHelper::int($row['lobby_id']),
            lobby_key: TypeHelper::string($row['lobby_key']),
            lobby_name: Yii::t('app-rule', TypeHelper::string($row['lobby_name'])),
            rule_key: TypeHelper::string($row['rule_key']),
            rule_name: Yii::t('app-rule', TypeHelper::string($row['rule_name'])),
            map_key: TypeHelper::string($row['map_key']),
            map_name: Yii::t('app-map', TypeHelper::string($row['map_name'])),
            weapon_key: TypeHelper::string($row['weapon_key']),
            weapon_name: Yii::t('app-weapon', TypeHelper::string($row['weapon_name'])),
            battles: TypeHelper::int($row['battles']),
            wins: TypeHelper::int($row['wins']),
            kill: TypeHelper::int($row['kill']),
            death: TypeHelper::int($row['death']),
        );
    }

    /**
     * Orders by the date (newest first), the lobby, and the names of the mode, the stage and the weapon
     * in the order of the language
     */
    public static function compare(self $a, self $b): int
    {
        return $b->date <=> $a->date
            ?: $a->lobby_id <=> $b->lobby_id
            ?: ArrayHelper::compareLocale($a->rule_name, $b->rule_name)
            ?: ArrayHelper::compareLocale($a->map_name, $b->map_name)
            ?: ArrayHelper::compareLocale($a->weapon_name, $b->weapon_name);
    }

    public function winRate(): ?float
    {
        return $this->battles < 1 ? null : $this->wins / $this->battles;
    }

    public function killsPerBattle(): ?float
    {
        return $this->battles < 1 ? null : $this->kill / $this->battles;
    }

    public function deathsPerBattle(): ?float
    {
        return $this->battles < 1 ? null : $this->death / $this->battles;
    }

    /**
     * Returns the kill ratio, 99.999 for kills without deaths, or null without kills and deaths
     */
    public function killRatio(): ?float
    {
        if ($this->death > 0) {
            return $this->kill / $this->death;
        }

        return $this->kill > 0 ? 99.999 : null;
    }
}
