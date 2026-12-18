<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\Battle3EntireStatsHelper as H;
use app\enums\EntireStatsExclusionReason3 as Reason;

use function array_merge;

final class Battle3EntireStatsHelperTest extends Unit
{
    private const int START_AT = 1_700_000_000;
    private const string PAIR_CUP = 'TGVhZ3VlTWF0Y2hFdmVudC1QYWlyQ3Vw';

    /**
     * @param array<string, mixed> $override
     * @param list<Reason> $expected
     */
    #[DataProvider('provideCases')]
    public function testDetectExclusionReasons(array $override, array $expected): void
    {
        $params = array_merge(
            [
                'isAutomated' => true,
                'startAt' => self::START_AT,
                'uploadedAt' => self::START_AT + 600,
                'lobbyKey' => 'xmatch',
                'ruleKey' => 'area',
                'eventInternalId' => null,
                'teamPlayerCounts' => [4, 4, 0],
                'ourTeamMeCount' => 1,
                'otherTeamsMeCount' => 0,
            ],
            $override,
        );

        $this->assertSame($expected, H::detectExclusionReasons(...$params));
    }

    /**
     * @return array<string, array{array<string, mixed>, list<Reason>}>
     */
    public static function provideCases(): array
    {
        $day = 86400;

        return [
            'usable' => [[], []],
            'not automated' => [
                ['isAutomated' => false],
                [Reason::NotAutomated],
            ],
            'no rule' => [
                ['ruleKey' => null],
                [Reason::IncompleteData],
            ],
            'no start time' => [
                ['startAt' => null],
                [Reason::NoStartTime],
            ],
            'start time after upload' => [
                ['uploadedAt' => self::START_AT - 1],
                [Reason::FutureStartTime],
            ],
            'just at the max delay with another reason' => [
                ['uploadedAt' => self::START_AT + 7 * $day, 'isAutomated' => false],
                [Reason::NotAutomated],
            ],
            'over the max delay with another reason' => [
                ['uploadedAt' => self::START_AT + 7 * $day + 1, 'isAutomated' => false],
                [Reason::NotAutomated, Reason::UploadedTooLate],
            ],
            'over 24h without other reasons (legacy limit)' => [
                ['uploadedAt' => self::START_AT + $day + 1],
                [Reason::UploadedTooLate],
            ],
            'over 24h with another reason' => [
                ['uploadedAt' => self::START_AT + $day + 1, 'teamPlayerCounts' => [4, 3, 0]],
                [Reason::InvalidPlayers],
            ],
            'just 24h without other reasons' => [
                ['uploadedAt' => self::START_AT + $day],
                [],
            ],
            'missing players' => [
                ['teamPlayerCounts' => [4, 0, 0]],
                [Reason::InvalidPlayers],
            ],
            'no me' => [
                ['ourTeamMeCount' => 0],
                [Reason::InvalidPlayers],
            ],
            'me in other team' => [
                ['otherTeamsMeCount' => 1],
                [Reason::InvalidPlayers],
            ],
            'unexpected third team' => [
                ['teamPlayerCounts' => [4, 4, 4]],
                [Reason::InvalidPlayers],
            ],
            'tricolor' => [
                [
                    'lobbyKey' => 'splatfest_open',
                    'ruleKey' => 'tricolor',
                    'teamPlayerCounts' => [4, 2, 2],
                ],
                [],
            ],
            'tricolor with missing players' => [
                [
                    'lobbyKey' => 'splatfest_open',
                    'ruleKey' => 'tricolor',
                    'teamPlayerCounts' => [4, 2, 1],
                ],
                [Reason::InvalidPlayers],
            ],
            'event' => [
                ['lobbyKey' => 'event', 'eventInternalId' => 'dummy'],
                [],
            ],
            'unknown event' => [
                ['lobbyKey' => 'event', 'teamPlayerCounts' => [4, 0, 0]],
                [Reason::UnknownEvent],
            ],
            'pair cup' => [
                [
                    'lobbyKey' => 'event',
                    'eventInternalId' => self::PAIR_CUP,
                    'teamPlayerCounts' => [2, 2, 0],
                ],
                [],
            ],
            'pair cup with 4v4' => [
                ['lobbyKey' => 'event', 'eventInternalId' => self::PAIR_CUP],
                [Reason::InvalidPlayers],
            ],
            'multiple reasons' => [
                ['isAutomated' => false, 'startAt' => null, 'teamPlayerCounts' => [0, 0, 0]],
                [Reason::NotAutomated, Reason::NoStartTime, Reason::InvalidPlayers],
            ],
        ];
    }

    /**
     * @return array<string, array{string, string, ?string, array{int, int, int}, int, int, bool}>
     */
    public static function providePlayers(): array
    {
        // lobby, rule, event, players of the teams, me in our team, me in the other teams, valid
        return [
            '4 vs 4' => ['regular', 'nawabari', null, [4, 4, 0], 1, 0, true],
            'missing player' => ['regular', 'nawabari', null, [4, 3, 0], 1, 0, false],
            'no me' => ['regular', 'nawabari', null, [4, 4, 0], 0, 0, false],
            'two me' => ['regular', 'nawabari', null, [4, 4, 0], 2, 0, false],
            'me in the other team' => ['regular', 'nawabari', null, [4, 4, 0], 1, 1, false],
            'third team out of tricolor' => ['regular', 'nawabari', null, [4, 4, 4], 1, 0, false],
            'tricolor, defense' => ['splatfest_open', 'tricolor', null, [4, 2, 2], 1, 0, true],
            'tricolor, attack' => ['splatfest_open', 'tricolor', null, [2, 4, 2], 1, 0, true],
            'tricolor, missing player' => ['splatfest_open', 'tricolor', null, [4, 2, 1], 1, 0, false],
            'pair cup' => ['event', 'area', self::PAIR_CUP, [2, 2, 0], 1, 0, true],
            'pair cup with 4 vs 4' => ['event', 'area', self::PAIR_CUP, [4, 4, 0], 1, 0, false],
            'other event' => ['event', 'area', 'other', [4, 4, 0], 1, 0, true],
        ];
    }

    /**
     * @param array{int, int, int} $teamPlayerCounts
     */
    #[DataProvider('providePlayers')]
    public function testIsValidPlayers(
        string $lobbyKey,
        string $ruleKey,
        ?string $eventInternalId,
        array $teamPlayerCounts,
        int $ourTeamMeCount,
        int $otherTeamsMeCount,
        bool $expected,
    ): void {
        $this->assertSame(
            $expected,
            H::isValidPlayers(
                $lobbyKey,
                $ruleKey,
                $eventInternalId,
                $teamPlayerCounts,
                $ourTeamMeCount,
                $otherTeamsMeCount,
            ),
        );
    }
}
