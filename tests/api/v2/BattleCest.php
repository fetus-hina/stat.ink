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
use app\models\Battle2;
use app\models\User;
use yii\helpers\Json;

use function codecept_data_dir;
use function file_get_contents;
use function is_array;
use function msgpack_pack;

/**
 * The battle API of v2 (/api/v2/battle), which splatnet2statink and IkaLog use
 */
final class BattleCest
{
    public function rejectsPostWithoutToken(ApiTester $I): void
    {
        $this->postBattle($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function rejectsPostWithInvalidToken(ApiTester $I): void
    {
        $I->amBearerAuthenticated('invalid-api-key');
        $this->postBattle($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    /**
     * The API key can be sent in the body as "apikey" instead of the Authorization header
     */
    public function acceptsApiKeyInBody(ApiTester $I): void
    {
        $user = $I->haveUser();

        $this->postBattle($I, [...$this->payload(), 'apikey' => $user->api_key]);
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->assertSame(1, $this->countBattles($user));
    }

    public function rejectsInvalidBattle(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $this->postBattle($I, [
            ...$this->payload(),
            'result' => 'unknown',
            'weapon' => 'no_such_weapon',
        ]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseIsJson();
        $I->seeResponseMatchesJsonType(['result' => 'array', 'weapon' => 'array'], '$.error');
        $I->assertSame(0, $this->countBattles($user));
    }

    /**
     * "test" is "validate" or "dry_run": the battle is validated, not saved
     */
    public function validatesWithoutSavingInTestMode(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        foreach (['validate', 'dry_run'] as $test) {
            $this->postBattle($I, [...$this->payload(), 'test' => $test]);
            $I->seeResponseCodeIs(HttpCode::OK);
            $I->assertSame(['validate' => true], Json::decode($I->grabResponse()));
        }
        $I->assertSame(0, $this->countBattles($user));

        $this->postBattle($I, [...$this->payload(), 'test' => 'validate', 'result' => 'unknown']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['result' => 'array'], '$.error');
    }

    public function createsBattle(ApiTester $I): void
    {
        $user = $I->haveUser('battle_owner');
        $I->amAuthenticatedAs($user);

        $this->postBattle($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->assertSame('', $I->grabResponse());

        $id = $this->grabBattleId($I);
        $I->seeHttpHeader('Location', "http://localhost/@battle_owner/spl2/{$id}");
        $I->seeHttpHeader('X-Api-Location', "http://localhost/api/v2/battle/{$id}");
        $I->seeHttpHeader('X-User-Screen-Name', 'battle_owner');
        $I->assertSame(1, $this->countBattles($user));

        $I->sendGet("/api/v2/battle/{$id}");
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'id' => (int)$id,
            'splatnet_number' => 1234,
            'url' => "http://localhost/@battle_owner/spl2/{$id}",
            'user' => ['screen_name' => 'battle_owner'],
            'lobby' => ['key' => 'standard'],
            'mode' => ['key' => 'gachi'],
            'rule' => ['key' => 'area'],
            'map' => ['key' => 'battera'],
            'weapon' => ['key' => 'sshooter'],
            'rank' => ['key' => 's+'],
            'rank_exp' => 3,
            'rank_after' => ['key' => 's+'],
            'rank_exp_after' => 4,
            'level' => 50,
            'result' => 'win',
            'knock_out' => true,
            'rank_in_team' => 1,
            'kill' => 8,
            'death' => 3,
            'kill_or_assist' => 10,
            'special' => 4,
            'my_point' => 1200,
            'estimate_gachi_power' => 2100,
            'my_team_count' => 100,
            'his_team_count' => 32,
            'species' => ['key' => 'inkling'],
            'gender' => ['key' => 'girl'],
            'gears' => [
                'headgear' => [
                    'gear' => ['key' => 'backwards_cap'],
                    'primary_ability' => ['key' => 'comeback'],
                ],
                'shoes' => ['gear' => ['key' => 'banana_basics']],
            ],
            'agent' => ['name' => 'splatnet2statink', 'version' => '1.8.4'],
            'automated' => true,
            'start_at' => ['time' => 1543000000],
            'end_at' => ['time' => 1543000180],
        ]);
        $I->assertSame(
            ['ink_saver_main', 'run_speed_up', 'swim_speed_up'],
            $I->grabDataFromResponseByJsonPath('$.gears.headgear.secondary_abilities[*].key'),
        );
        $I->assertSame(
            ['Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo', 'Foxtrot', 'Golf', 'Hotel'],
            $I->grabDataFromResponseByJsonPath('$.players[*].name'),
        );
        $I->seeResponseContainsJson([
            'players' => [
                [
                    'team' => 'my',
                    'is_me' => true,
                    'weapon' => ['key' => 'sshooter'],
                    'rank' => ['key' => 's+'],
                    'kill' => 8,
                    'point' => 1200,
                    'splatnet_id' => '0123456789abcdef',
                ],
            ],
        ]);
    }

    /**
     * The decimal columns are numbers of JSON with one fractional digit, not strings
     */
    public function returnsDecimalsAsNumbers(ApiTester $I): void
    {
        $I->amAuthenticatedAs($I->haveUser());

        $this->postBattle($I, [
            ...$this->payload(),
            'x_power' => 2100.5,
            'x_power_after' => 2110,
            'league_point' => 2000,
            'fest_power' => 1800.3,
            'my_team_percent' => 52.3,
            'his_team_percent' => 44.1,
        ]);
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $I->sendGet("/api/v2/battle/{$this->grabBattleId($I)}");
        $I->seeResponseCodeIs(HttpCode::OK);
        $expected = [
            'x_power' => 2100.5,
            'x_power_after' => 2110.0,
            'league_point' => 2000.0,
            'fest_power' => 1800.3,
            'my_team_percent' => 52.3,
            'his_team_percent' => 44.1,
        ];
        foreach ($expected as $key => $value) {
            $I->assertSame([$value], $I->grabDataFromResponseByJsonPath("$.{$key}"), $key);
        }
    }

    /**
     * The same uuid in a day returns the saved battle with 302 Found instead of creating another
     */
    public function returnsSameBattleForSameUuid(ApiTester $I): void
    {
        $user = $I->haveUser('battle_owner');
        $I->amAuthenticatedAs($user);
        $this->postBattle($I, $this->payload());
        $id = $this->grabBattleId($I);

        $I->stopFollowingRedirects();
        $this->postBattle($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::FOUND);
        $I->seeHttpHeader('Location', "http://localhost/@battle_owner/spl2/{$id}");
        $I->seeHttpHeader('X-Battle-ID', $id);

        $I->assertSame(1, $this->countBattles($user));
    }

    public function createsBattleOfEachUserForSameUuid(ApiTester $I): void
    {
        $alice = $I->haveUser('alice');
        $bob = $I->haveUser('bob');

        $I->amAuthenticatedAs($alice);
        $this->postBattle($I, $this->payload());
        $aliceBattle = $this->grabBattleId($I);

        $I->amAuthenticatedAs($bob);
        $this->postBattle($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->assertNotSame($aliceBattle, $this->grabBattleId($I));

        $I->assertSame(1, $this->countBattles($alice));
        $I->assertSame(1, $this->countBattles($bob));
    }

    /**
     * IkaLog posts in MessagePack
     */
    public function acceptsMessagePack(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $I->haveHttpHeader('Content-Type', 'application/x-msgpack');
        $I->sendPost('/api/v2/battle', msgpack_pack($this->payload()));
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->assertSame(1, $this->countBattles($user));
    }

    public function returnsNotFoundForUnknownBattle(ApiTester $I): void
    {
        $I->sendGet('/api/v2/battle/999999999');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function listsBattlesOfUser(ApiTester $I): void
    {
        $user = $I->haveUser('battle_owner');
        $I->amAuthenticatedAs($user);
        $this->postBattle($I, $this->payload());
        $id = (int)$this->grabBattleId($I);

        // Without authentication
        $I->deleteHeader('Authorization');
        $I->sendGet('/api/v2/battle', ['screen_name' => 'battle_owner']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->assertSame([$id], $I->grabDataFromResponseByJsonPath('$[*].id'));
        $I->seeResponseContainsJson([['map' => ['key' => 'battera']]]);

        $I->sendGet('/api/v2/battle', ['screen_name' => 'battle_owner', 'only' => 'splatnet_number']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([1234], Json::decode($I->grabResponse()));
    }

    public function rejectsInvalidListQuery(ApiTester $I): void
    {
        // "only" needs "screen_name"
        $I->sendGet('/api/v2/battle', ['only' => 'splatnet_number']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['screen_name' => 'array']);

        $I->sendGet('/api/v2/battle', ['screen_name' => 'no_such_user']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['screen_name' => 'array']);
    }

    public function listsBattlesOfAuthenticatedUser(ApiTester $I): void
    {
        $owner = $I->haveUser('battle_owner');
        $I->amAuthenticatedAs($owner);
        $this->postBattle($I, $this->payload());
        $id = (int)$this->grabBattleId($I);

        $I->sendGet('/api/v2/user-battle');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([$id], $I->grabDataFromResponseByJsonPath('$[*].id'));

        $I->sendGet('/api/v2/user-battle', ['only' => 'splatnet_number']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([1234], Json::decode($I->grabResponse()));

        $I->amAuthenticatedAs($I->haveUser('someone_else'));
        $I->sendGet('/api/v2/user-battle');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([], Json::decode($I->grabResponse()));
    }

    public function rejectsUserBattleWithoutToken(ApiTester $I): void
    {
        $I->sendGet('/api/v2/user-battle');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function returnsUserStats(ApiTester $I): void
    {
        $I->haveUser('battle_owner');

        $I->sendGet('/api/v2/user-stats', ['screen_name' => 'battle_owner']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->seeResponseMatchesJsonType(['entire' => 'array']);

        $I->sendGet('/api/v2/user-stats', ['screen_name' => 'no_such_user']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['screen_name' => 'array'], '$.error');
    }

    public function answersPreflightOfPost(ApiTester $I): void
    {
        $I->sendOptions('/api/v2/battle');
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
        $I->seeHttpHeader('Access-Control-Allow-Origin', '*');
        $I->seeHttpHeader('Access-Control-Allow-Methods', 'GET, HEAD, POST, OPTIONS');
        $I->seeHttpHeader('Access-Control-Allow-Headers', 'Accept, Authorization, Content-Type, Origin, X-Requested-With');
    }

    public function answersPreflightOfReadOnly(ApiTester $I): void
    {
        foreach (['/api/v2/battle/1', '/api/v2/user-battle'] as $path) {
            $I->sendOptions($path);
            $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
            $I->seeHttpHeader('Access-Control-Allow-Origin', '*');
            $I->seeHttpHeader('Access-Control-Allow-Methods', 'GET, HEAD, OPTIONS');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $payload = Json::decode(
            (string)file_get_contents(codecept_data_dir('api/v2/battle/gachi-area.json')),
        );
        if (!is_array($payload)) {
            throw new RuntimeException('The payload is not an object');
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function postBattle(ApiTester $I, array $payload): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/v2/battle', Json::encode($payload));
    }

    private function grabBattleId(ApiTester $I): string
    {
        $id = $I->grabHttpHeader('X-Battle-ID');
        $I->assertNotEmpty($id);
        return (string)$id;
    }

    private function countBattles(User $user): int
    {
        return (int)Battle2::find()
            ->andWhere(['user_id' => $user->id])
            ->count();
    }
}
