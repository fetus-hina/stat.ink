<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\api\v2;

use ApiTester;
use Codeception\Util\HttpCode;
use RuntimeException;
use app\models\Salmon2;
use app\models\User;
use yii\helpers\Json;

use function array_is_list;
use function array_map;
use function codecept_data_dir;
use function file_get_contents;
use function is_array;
use function preg_match;

/**
 * The Salmon Run API of v2 (/api/v2/salmon), which splatnet2statink uses
 */
final class SalmonCest
{
    public function rejectsPostWithoutToken(ApiTester $I): void
    {
        $this->postSalmon($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function rejectsPostWithInvalidToken(ApiTester $I): void
    {
        $I->amBearerAuthenticated('invalid-api-key');
        $this->postSalmon($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function rejectsInvalidSalmon(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $this->postSalmon($I, [
            ...$this->payload(),
            'stage' => 'no_such_stage',
            'clear_waves' => 4,
        ]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseIsJson();
        $I->seeResponseMatchesJsonType(['stage' => 'array', 'clear_waves' => 'array'], '$.error');
        $I->assertSame(0, $this->countSalmon($user));
    }

    public function rejectsInvalidWavesAndPlayers(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);
        $payload = $this->payload();

        $this->postSalmon($I, [
            ...$payload,
            'waves' => [...$this->listOf($payload['waves']), ['golden_egg_quota' => 20]],
        ]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['waves' => 'array'], '$.error');

        $teammates = $this->listOf($payload['teammates']);
        $this->postSalmon($I, [...$payload, 'teammates' => [...$teammates, $teammates[0]]]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['teammates' => 'array'], '$.error');

        $this->postSalmon($I, [
            ...$payload,
            'my_data' => [...$this->mapOf($payload['my_data']), 'special' => 'no_such_special'],
        ]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['my_data' => 'array'], '$.error');

        $I->assertSame(0, $this->countSalmon($user));
    }

    public function createsSalmon(ApiTester $I): void
    {
        $user = $I->haveUser('salmon_owner');
        $I->amAuthenticatedAs($user);

        $this->postSalmon($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->assertSame('', $I->grabResponse());

        $id = $this->grabSalmonId($I);
        $I->seeHttpHeader('Location', "http://localhost/@salmon_owner/salmon/{$id}");
        $I->assertSame(1, $this->countSalmon($user));

        $I->sendGet("/api/v2/salmon/{$id}");
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'id' => $id,
            'uuid' => '8d0c3f6e-2b7a-4c1d-9e5f-0a1b2c3d4e5f',
            'splatnet_number' => 5436,
            'url' => "http://localhost/@salmon_owner/salmon/{$id}",
            'api_endpoint' => "http://localhost/api/v2/salmon/{$id}",
            'user' => ['screen_name' => 'salmon_owner'],
            'stage' => ['key' => 'tokishirazu'],
            'is_cleared' => true,
            'fail_reason' => null,
            'clear_waves' => 3,
            'title' => ['key' => 'profreshional'],
            'title_exp' => 400,
            'title_after' => ['key' => 'profreshional'],
            'title_exp_after' => 420,
            'my_data' => [
                'splatnet_id' => '3f6fb10a91b0c551',
                'name' => 'Alpha',
                'special' => ['key' => 'presser'],
                'rescue' => 3,
                'death' => 2,
                'golden_egg_delivered' => 21,
                'power_egg_collected' => 818,
                'species' => ['key' => 'inkling'],
                'gender' => ['key' => 'girl'],
                'special_uses' => [0, 1, 1],
            ],
            'agent' => ['name' => 'splatnet2statink', 'version' => '1.5.3'],
            'automated' => true,
            'shift_start_at' => ['time' => 1573106400],
            'start_at' => ['time' => 1573151096],
            'end_at' => ['time' => 1573151396],
        ]);
        // The decimal column comes as a string
        $I->assertSame(['174.2'], $I->grabDataFromResponseByJsonPath('$.danger_rate'));
        $I->assertSame(
            ['high', 'normal', 'low'],
            $I->grabDataFromResponseByJsonPath('$.waves[*].water_level.key'),
        );
        $I->assertSame(
            [null, ['key' => 'rush'], null],
            array_map(
                static fn (mixed $known): mixed => is_array($known) ? ['key' => $known['key'] ?? null] : $known,
                $I->grabDataFromResponseByJsonPath('$.waves[*].known_occurrence'),
            ),
        );
        $I->assertSame(
            [24, 22, 25],
            $I->grabDataFromResponseByJsonPath('$.waves[*].golden_egg_delivered'),
        );
        $I->assertSame(
            ['wakaba', 'hydra', 'sshooter'],
            $I->grabDataFromResponseByJsonPath('$.my_data.weapons[*].key'),
        );
        $I->assertSame(
            ['Bravo', 'Charlie', 'Delta'],
            $I->grabDataFromResponseByJsonPath('$.teammates[*].name'),
        );
    }

    /**
     * The same uuid in a day returns the saved job with 302 Found instead of creating another
     */
    public function returnsSameSalmonForSameUuid(ApiTester $I): void
    {
        $user = $I->haveUser('salmon_owner');
        $I->amAuthenticatedAs($user);
        $this->postSalmon($I, $this->payload());
        $id = $this->grabSalmonId($I);

        $I->stopFollowingRedirects();
        $this->postSalmon($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::FOUND);
        $I->assertSame('', $I->grabResponse());
        $I->seeHttpHeader('Location', "http://localhost/@salmon_owner/salmon/{$id}");

        $I->assertSame(1, $this->countSalmon($user));
    }

    public function createsSalmonOfEachUserForSameUuid(ApiTester $I): void
    {
        $alice = $I->haveUser('alice');
        $bob = $I->haveUser('bob');

        $I->amAuthenticatedAs($alice);
        $this->postSalmon($I, $this->payload());
        $aliceSalmon = $this->grabSalmonId($I);

        $I->amAuthenticatedAs($bob);
        $this->postSalmon($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->assertNotSame($aliceSalmon, $this->grabSalmonId($I));

        $I->assertSame(1, $this->countSalmon($alice));
        $I->assertSame(1, $this->countSalmon($bob));
    }

    public function returnsNotFoundForUnknownSalmon(ApiTester $I): void
    {
        $I->sendGet('/api/v2/salmon/999999999');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function listsSalmonOfUser(ApiTester $I): void
    {
        $user = $I->haveUser('salmon_owner');
        $I->amAuthenticatedAs($user);
        $this->postSalmon($I, $this->payload());
        $id = $this->grabSalmonId($I);

        // Without authentication
        $I->deleteHeader('Authorization');
        $I->sendGet('/api/v2/salmon', ['screen_name' => 'salmon_owner']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->assertSame([$id], $I->grabDataFromResponseByJsonPath('$[*].id'));
        $I->seeResponseContainsJson([['stage' => ['key' => 'tokishirazu']]]);

        $I->sendGet('/api/v2/salmon', ['screen_name' => 'salmon_owner', 'only' => 'splatnet_number']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([5436], Json::decode($I->grabResponse()));
    }

    public function rejectsInvalidListQuery(ApiTester $I): void
    {
        // "only" needs "screen_name"
        $I->sendGet('/api/v2/salmon', ['only' => 'splatnet_number']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['screen_name' => 'array']);

        $I->sendGet('/api/v2/salmon', ['screen_name' => 'no_such_user']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['screen_name' => 'array']);
    }

    public function listsSalmonOfAuthenticatedUser(ApiTester $I): void
    {
        $owner = $I->haveUser('salmon_owner');
        $I->amAuthenticatedAs($owner);
        $this->postSalmon($I, $this->payload());
        $id = $this->grabSalmonId($I);

        $I->sendGet('/api/v2/user-salmon');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([$id], $I->grabDataFromResponseByJsonPath('$[*].id'));

        $I->sendGet('/api/v2/user-salmon', ['only' => 'splatnet_number']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([5436], Json::decode($I->grabResponse()));

        $I->amAuthenticatedAs($I->haveUser('someone_else'));
        $I->sendGet('/api/v2/user-salmon');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([], Json::decode($I->grabResponse()));
    }

    public function rejectsUserSalmonWithoutToken(ApiTester $I): void
    {
        $I->sendGet('/api/v2/user-salmon');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function rejectsStatsWithoutToken(ApiTester $I): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/v2/salmon-stats', Json::encode($this->statsPayload()));
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);

        $I->sendGet('/api/v2/salmon-stats');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function rejectsInvalidStats(ApiTester $I): void
    {
        $I->amAuthenticatedAs($I->haveUser());

        $this->postStats($I, [...$this->statsPayload(), 'work_count' => -1, 'as_of' => 1]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['work_count' => 'array', 'as_of' => 'array'], '$.error');
    }

    public function createsStats(ApiTester $I): void
    {
        $I->amAuthenticatedAs($I->haveUser());

        $I->sendGet('/api/v2/salmon-stats');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);

        $this->postStats($I, $this->statsPayload());
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $location = $I->grabHttpHeader('Location');
        $I->assertIsString($location);
        $I->assertSame(1, preg_match('#^http://localhost/api/v2/salmon-stats\?id=\d+$#', $location));

        $expected = [
            'work_count' => 250,
            'total_golden_eggs' => 4000,
            'total_eggs' => 150000,
            'total_rescued' => 500,
            'total_point' => 30000,
            'as_of' => ['time' => 1573151396],
        ];

        // The latest stats, and the stats by its id
        $I->sendGet('/api/v2/salmon-stats');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson($expected);

        $I->sendGet($location);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson($expected);
    }

    /**
     * The same stats as the latest ones returns them with 302 Found instead of creating another
     */
    public function returnsSameStatsForSameValues(ApiTester $I): void
    {
        $I->amAuthenticatedAs($I->haveUser());
        $this->postStats($I, $this->statsPayload());
        $location = $I->grabHttpHeader('Location');

        $I->stopFollowingRedirects();
        $this->postStats($I, $this->statsPayload());
        $I->seeResponseCodeIs(HttpCode::FOUND);
        $I->seeHttpHeader('Location', (string)$location);

        $this->postStats($I, [...$this->statsPayload(), 'work_count' => 251]);
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->assertNotSame($location, $I->grabHttpHeader('Location'));
    }

    /**
     * The stats of other users are not found
     */
    public function hidesStatsOfOtherUsers(ApiTester $I): void
    {
        $I->amAuthenticatedAs($I->haveUser('alice'));
        $this->postStats($I, $this->statsPayload());
        $location = (string)$I->grabHttpHeader('Location');

        $I->amAuthenticatedAs($I->haveUser('bob'));
        $I->sendGet($location);
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function answersPreflightOfPost(ApiTester $I): void
    {
        foreach (['/api/v2/salmon', '/api/v2/salmon-stats', '/api/v2/user-salmon'] as $path) {
            $I->sendOptions($path);
            $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
            $I->seeHttpHeader('Access-Control-Allow-Origin', '*');
            $I->seeHttpHeader('Access-Control-Allow-Methods', 'GET, HEAD, POST, OPTIONS');
            $I->seeHttpHeader(
                'Access-Control-Allow-Headers',
                'Accept, Authorization, Content-Type, Origin, X-Requested-With',
            );
        }
    }

    public function answersPreflightOfReadOnly(ApiTester $I): void
    {
        $I->sendOptions('/api/v2/salmon/1');
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
        $I->seeHttpHeader('Access-Control-Allow-Origin', '*');
        $I->seeHttpHeader('Access-Control-Allow-Methods', 'GET, HEAD, OPTIONS');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $payload = Json::decode(
            (string)file_get_contents(codecept_data_dir('api/v2/salmon/tokishirazu.json')),
        );
        if (!is_array($payload)) {
            throw new RuntimeException('The payload is not an object');
        }

        return $payload;
    }

    /**
     * @return array<string, int>
     */
    private function statsPayload(): array
    {
        return [
            'work_count' => 250,
            'total_golden_eggs' => 4000,
            'total_eggs' => 150000,
            'total_rescued' => 500,
            'total_point' => 30000,
            'as_of' => 1573151396,
        ];
    }

    /**
     * @return list<mixed>
     */
    private function listOf(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new RuntimeException('The value is not a list');
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapOf(mixed $value): array
    {
        if (!is_array($value)) {
            throw new RuntimeException('The value is not an object');
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function postSalmon(ApiTester $I, array $payload): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/v2/salmon', Json::encode($payload));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function postStats(ApiTester $I, array $payload): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/v2/salmon-stats', Json::encode($payload));
    }

    /**
     * The id of the posted job, from X-Api-Location
     */
    private function grabSalmonId(ApiTester $I): int
    {
        $location = (string)$I->grabHttpHeader('X-Api-Location');
        $I->assertSame(1, preg_match('#^http://localhost/api/v2/salmon/(\d+)$#', $location, $match));
        return (int)$match[1];
    }

    private function countSalmon(User $user): int
    {
        return (int)Salmon2::find()
            ->andWhere(['user_id' => $user->id])
            ->count();
    }
}
