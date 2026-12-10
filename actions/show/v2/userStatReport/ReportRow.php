<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v2\userStatReport;

use DateTimeImmutable;
use DateTimeZone;
use TypeError;
use Yii;
use app\components\helpers\KillRatio;
use app\components\helpers\TypeHelper;
use app\components\helpers\WinRate;
use yii\helpers\ArrayHelper;

use function sprintf;
use function strcmp;
use function version_compare;

/**
 * The battles of a day with a lobby, a mode, a team, a stage, a weapon and a version of Splatoon 2
 */
final readonly class ReportRow
{
    /**
     * @param DateTimeImmutable $date The start of the day
     * @param string $ruleName The translated name
     * @param string $mapName The translated name
     * @param string $weaponName The translated name
     * @param int $killsForRatio The kills of the battles that have both the kills and the deaths
     * @param int $deathsForRatio The deaths of the battles that have both the kills and the deaths
     */
    public function __construct(
        public DateTimeImmutable $date,
        public int $lobbyId,
        public string $lobbyKey,
        public int $modeId,
        public string $modeKey,
        public int $ruleId,
        public string $ruleKey,
        public string $ruleName,
        public ?string $teamId,
        public string $mapKey,
        public string $mapName,
        public string $weaponKey,
        public string $weaponName,
        public string $versionTag,
        public string $versionName,
        public int $battles,
        public int $wins,
        public int $killsForRatio,
        public int $deathsForRatio,
        public ValueSummary $kill,
        public ValueSummary $death,
        public ValueSummary $killOrAssist,
        public ValueSummary $special,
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
            lobbyId: TypeHelper::int($row['lobby_id']),
            lobbyKey: TypeHelper::string($row['lobby_key']),
            modeId: TypeHelper::int($row['mode_id']),
            modeKey: TypeHelper::string($row['mode_key']),
            ruleId: TypeHelper::int($row['rule_id']),
            ruleKey: TypeHelper::string($row['rule_key']),
            ruleName: Yii::t('app-rule2', TypeHelper::string($row['rule_name'])),
            teamId: TypeHelper::stringOrNull($row['team_id']),
            mapKey: TypeHelper::string($row['map_key']),
            mapName: Yii::t('app-map2', TypeHelper::string($row['map_name'])),
            weaponKey: TypeHelper::string($row['weapon_key']),
            weaponName: Yii::t('app-weapon2', TypeHelper::string($row['weapon_name'])),
            versionTag: TypeHelper::string($row['version_tag']),
            versionName: TypeHelper::string($row['version_name']),
            battles: TypeHelper::int($row['battles']),
            wins: TypeHelper::int($row['wins']),
            killsForRatio: TypeHelper::int($row['kills_for_ratio']),
            deathsForRatio: TypeHelper::int($row['deaths_for_ratio']),
            kill: ValueSummary::fromRow($row, 'kill'),
            death: ValueSummary::fromRow($row, 'death'),
            killOrAssist: ValueSummary::fromRow($row, 'kill_or_assist'),
            special: ValueSummary::fromRow($row, 'special'),
        );
    }

    /**
     * Orders by the date (newest first), the lobby, the mode, the team, the rule, the names of the
     * stage and the weapon in the order of the language, and the version (newest first)
     *
     * The rows of a day that the game was updated differ only in the version, which the report does
     * not show; it fixes their order.
     */
    public static function compare(self $a, self $b): int
    {
        return $b->date <=> $a->date
            ?: $a->lobbyId <=> $b->lobbyId
            ?: $a->modeId <=> $b->modeId
            ?: strcmp($a->teamId ?? '', $b->teamId ?? '')
            ?: $a->ruleId <=> $b->ruleId
            ?: ArrayHelper::compareLocale($a->mapName, $b->mapName)
            ?: ArrayHelper::compareLocale($a->weaponName, $b->weaponName)
            ?: version_compare($b->versionTag, $a->versionTag);
    }

    /**
     * Returns the translated name of the battle type, such as "Ranked Battle" or "Splatfest (Pro)"
     */
    public function lobbyName(): string
    {
        return match ($this->lobbyKey) {
            'standard' => match (true) {
                $this->modeKey === 'fest' => version_compare($this->versionTag, '4.0.0', '>=')
                    ? Yii::t('app-rule2', 'Splatfest (Pro)')
                    : Yii::t('app-rule2', 'Splatfest (Solo)'),
                $this->ruleKey === 'nawabari' => Yii::t('app-rule2', 'Regular Battle'),
                default => Yii::t('app-rule2', 'Ranked Battle'),
            },
            'fest_normal' => Yii::t('app-rule2', 'Splatfest (Normal)'),
            'squad_2' => Yii::t('app-rule2', 'League Battle (Twin)'),
            'squad_4' => $this->modeKey === 'fest'
                ? Yii::t('app-rule2', 'Splatfest (Team)')
                : Yii::t('app-rule2', 'League Battle (Quad)'),
            default => $this->lobbyKey,
        };
    }

    /**
     * Returns the value of the "rule" filter of the battle list, such as "standard-gachi-area"
     */
    public function ruleFilter(): string
    {
        return sprintf('%s-%s-%s', $this->lobbyKey, $this->modeKey, $this->ruleKey);
    }

    /**
     * @see WinRate::fromCounts()
     */
    public function winRate(): ?float
    {
        return WinRate::fromCounts($this->wins, $this->battles);
    }

    /**
     * Returns the kill ratio of the battles that have both the kills and the deaths
     *
     * @see KillRatio::fromCounts()
     */
    public function killRatio(): ?float
    {
        return KillRatio::fromCounts($this->killsForRatio, $this->deathsForRatio);
    }
}
