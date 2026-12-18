<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\api\v1;

use ApiTester;
use Codeception\Util\HttpCode;
use RuntimeException;
use app\models\Battle;
use app\models\User;
use yii\helpers\Json;

use function array_key_first;
use function codecept_data_dir;
use function file_get_contents;
use function is_array;
use function is_int;
use function msgpack_pack;

/**
 * The battle API of v1 (/api/v1/battle), which IkaLog uses
 *
 * The API key is sent in the body as "apikey".
 */
final class BattleCest
{
    public function rejectsPostWithoutApiKey(ApiTester $I): void
    {
        $this->sendBattle($I, 'POST', $this->payload());
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseIsJson();
        $I->seeResponseMatchesJsonType(['apikey' => 'array'], '$.error');
    }

    public function rejectsPostWithUnknownApiKey(ApiTester $I): void
    {
        $this->sendBattle($I, 'POST', [...$this->payload(), 'apikey' => 'invalid-api-key']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['apikey' => 'array'], '$.error');
    }

    public function rejectsInvalidBattle(ApiTester $I): void
    {
        $user = $I->haveUser();

        $this->sendBattle($I, 'POST', [
            ...$this->payload($user),
            'result' => 'unknown',
            'weapon' => 'no_such_weapon',
        ]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['result' => 'array', 'weapon' => 'array'], '$.error');
        $I->assertSame(0, $this->countBattles($user));
    }

    public function validatesWithoutSavingInTestMode(ApiTester $I): void
    {
        $user = $I->haveUser();

        $this->sendBattle($I, 'POST', [...$this->payload($user), 'test' => 'validate']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(['validate' => true], Json::decode($I->grabResponse()));

        // dry_run returns the battle as it would be saved
        $this->sendBattle($I, 'POST', [...$this->payload($user), 'test' => 'dry_run']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson([
            'map' => ['key' => 'arowana'],
            'agent' => ['name' => 'IkaLog', 'version' => '1.0.0'],
        ]);

        $I->assertSame(0, $this->countBattles($user));
    }

    public function createsBattle(ApiTester $I): void
    {
        $user = $I->haveUser('battle_owner');

        $this->sendBattle($I, 'POST', $this->payload($user));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $id = $this->grabBattleId($I);
        $I->assertSame(1, $this->countBattles($user));

        $I->sendGet('/api/v1/battle', ['id' => $id]);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson([
            'id' => $id,
            'url' => "http://localhost/@battle_owner/spl1/{$id}",
            'user' => ['screen_name' => 'battle_owner'],
            'lobby' => ['key' => 'standard'],
            'rule' => ['key' => 'area'],
            'map' => ['key' => 'arowana'],
            'weapon' => ['key' => 'wakaba'],
            'rank' => ['key' => 'a+'],
            'rank_exp' => 30,
            'rank_after' => ['key' => 'a+'],
            'rank_exp_after' => 40,
            'level' => 49,
            'level_after' => 50,
            'result' => 'win',
            'knock_out' => true,
            'rank_in_team' => 1,
            'kill' => 7,
            'death' => 2,
            'my_point' => 1050,
            'my_team_count' => 100,
            'his_team_count' => 25,
            'gender' => ['key' => 'girl'],
            'gears' => [
                'headgear' => [
                    'gear' => ['key' => 'white_headband'],
                    'primary_ability' => ['key' => 'ink_recovery_up'],
                ],
                'clothing' => ['gear' => ['key' => 'basic_tee']],
                'shoes' => ['gear' => ['key' => 'cream_basics']],
            ],
            'agent' => ['name' => 'IkaLog', 'version' => '1.0.0'],
            'automated' => true,
            'start_at' => ['time' => 1470000000],
            'end_at' => ['time' => 1470000180],
        ]);
        $I->assertSame(
            ['run_speed_up', 'damage_up'],
            $I->grabDataFromResponseByJsonPath('$.gears.headgear.secondary_abilities[*].key'),
        );
        $I->assertSame(
            ['my', 'my', 'my', 'my', 'his', 'his', 'his', 'his'],
            $I->grabDataFromResponseByJsonPath('$.players[*].team'),
        );
        $I->seeResponseContainsJson([
            'players' => [
                ['team' => 'my', 'is_me' => true, 'weapon' => ['key' => 'wakaba'], 'kill' => 7, 'point' => 1050],
            ],
        ]);
        $reasons = [];
        foreach ($I->grabDataFromResponseByJsonPath('$.death_reasons[*]') as $reason) {
            $I->assertIsArray($reason);
            $reasons[$reason['reason']['key']] = $reason['count'];
        }
        $I->assertEquals(['splashbomb' => 1, 'sshooter' => 1], $reasons);
    }

    /**
     * The same uuid in a day returns the saved battle instead of creating another
     */
    public function returnsSameBattleForSameUuid(ApiTester $I): void
    {
        $user = $I->haveUser();
        $this->sendBattle($I, 'POST', $this->payload($user));
        $id = $this->grabBattleId($I);

        $this->sendBattle($I, 'POST', $this->payload($user));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame($id, $this->grabBattleId($I));
        $I->assertSame(1, $this->countBattles($user));
    }

    public function createsBattleOfEachUserForSameUuid(ApiTester $I): void
    {
        $alice = $I->haveUser('alice');
        $bob = $I->haveUser('bob');

        $this->sendBattle($I, 'POST', $this->payload($alice));
        $aliceBattle = $this->grabBattleId($I);
        $this->sendBattle($I, 'POST', $this->payload($bob));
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

        $I->haveHttpHeader('Content-Type', 'application/x-msgpack');
        $I->sendPost('/api/v1/battle', msgpack_pack($this->payload($user)));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(1, $this->countBattles($user));
    }

    public function listsBattles(ApiTester $I): void
    {
        $owner = $I->haveUser('battle_owner');
        $this->sendBattle($I, 'POST', $this->payload($owner));
        $first = $this->grabBattleId($I);
        $this->sendBattle($I, 'POST', [...$this->payload($owner), 'uuid' => 'another-battle']);
        $second = $this->grabBattleId($I);
        $other = $I->haveUser('someone_else');
        $this->sendBattle($I, 'POST', $this->payload($other));

        // Newer first
        $I->sendGet('/api/v1/battle', ['screen_name' => 'battle_owner']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->assertSame([$second, $first], $I->grabDataFromResponseByJsonPath('$[*].id'));

        $I->sendGet('/api/v1/battle', ['screen_name' => 'battle_owner', 'count' => 1]);
        $I->assertSame([$second], $I->grabDataFromResponseByJsonPath('$[*].id'));

        $I->sendGet('/api/v1/battle', ['screen_name' => 'battle_owner', 'older_than' => $second]);
        $I->assertSame([$first], $I->grabDataFromResponseByJsonPath('$[*].id'));

        $I->sendGet('/api/v1/battle', ['screen_name' => 'battle_owner', 'newer_than' => $first]);
        $I->assertSame([$second], $I->grabDataFromResponseByJsonPath('$[*].id'));
    }

    public function rejectsInvalidListQuery(ApiTester $I): void
    {
        $queries = [
            ['screen_name' => 'no_such_user'],
            ['id' => 'abc'],
            ['id' => 999999999],
            ['count' => 101],
        ];
        foreach ($queries as $query) {
            $I->sendGet('/api/v1/battle', $query);
            $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
            $I->seeResponseIsJson();
            $I->seeResponseMatchesJsonType([(string)array_key_first($query) => 'array'], '$.error');
        }
    }

    public function updatesBattle(ApiTester $I): void
    {
        $user = $I->haveUser();
        $this->sendBattle($I, 'POST', $this->payload($user));
        $id = $this->grabBattleId($I);

        $this->sendBattle($I, 'PATCH', [
            'apikey' => $user->api_key,
            'id' => $id,
            'note' => 'a note',
            'link_url' => 'https://example.com/video',
        ]);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['id' => $id, 'note' => 'a note', 'link_url' => 'https://example.com/video']);

        $battle = Battle::findOne(['id' => $id]) ?? throw new RuntimeException('No battle');
        $I->assertSame('a note', $battle->note);
        $I->assertSame('https://example.com/video', $battle->link_url);
    }

    public function validatesUpdateWithoutSavingInTestMode(ApiTester $I): void
    {
        $user = $I->haveUser();
        $this->sendBattle($I, 'POST', $this->payload($user));
        $id = $this->grabBattleId($I);

        $this->sendBattle($I, 'PATCH', [
            'apikey' => $user->api_key,
            'id' => $id,
            'note' => 'a note',
            'test' => 'validate',
        ]);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(['validate' => true], Json::decode($I->grabResponse()));

        $battle = Battle::findOne(['id' => $id]) ?? throw new RuntimeException('No battle');
        $I->assertNull($battle->note);
    }

    public function rejectsUpdateOfBattleOfOtherUser(ApiTester $I): void
    {
        $this->sendBattle($I, 'POST', $this->payload($I->haveUser('alice')));
        $id = $this->grabBattleId($I);

        $this->sendBattle($I, 'PATCH', [
            'apikey' => $I->haveUser('bob')->api_key,
            'id' => $id,
            'note' => 'a note',
        ]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['id' => 'array'], '$.error');

        $battle = Battle::findOne(['id' => $id]) ?? throw new RuntimeException('No battle');
        $I->assertNull($battle->note);
    }

    /**
     * Only the battles of the user that were not posted automatically are deleted
     */
    public function deletesBattles(ApiTester $I): void
    {
        $user = $I->haveUser();
        $this->sendBattle($I, 'POST', [...$this->payload($user), 'automated' => 'no']);
        $manual = $this->grabBattleId($I);
        $this->sendBattle($I, 'POST', [...$this->payload($user), 'uuid' => 'automated-battle']);
        $automated = $this->grabBattleId($I);
        $this->sendBattle($I, 'POST', $this->payload($I->haveUser('someone_else')));
        $othersBattle = $this->grabBattleId($I);

        $this->sendBattle($I, 'DELETE', [
            'apikey' => $user->api_key,
            'id' => [$manual, $automated, $othersBattle, 999999999],
        ]);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertEquals(
            [
                'deleted' => [
                    ['id' => $manual, 'error' => null],
                ],
                'not-deleted' => [
                    ['id' => $automated, 'error' => 'automated result'],
                    ['id' => $othersBattle, 'error' => 'user not match'],
                    ['id' => 999999999, 'error' => 'not found'],
                ],
            ],
            Json::decode($I->grabResponse()),
        );

        $I->assertNull(Battle::findOne(['id' => $manual]));
        $I->assertNotNull(Battle::findOne(['id' => $automated]));
        $I->assertNotNull(Battle::findOne(['id' => $othersBattle]));
    }

    public function validatesDeleteWithoutDeletingInTestMode(ApiTester $I): void
    {
        $user = $I->haveUser();
        $this->sendBattle($I, 'POST', [...$this->payload($user), 'automated' => 'no']);
        $id = $this->grabBattleId($I);

        foreach (['validate', 'dry_run'] as $test) {
            $this->sendBattle($I, 'DELETE', ['apikey' => $user->api_key, 'id' => $id, 'test' => $test]);
            $I->seeResponseCodeIs(HttpCode::OK);
        }
        $I->assertSame(1, $this->countBattles($user));
    }

    public function rejectsInvalidDelete(ApiTester $I): void
    {
        $this->sendBattle($I, 'DELETE', ['id' => 1]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['apikey' => 'array'], '$.error');

        $this->sendBattle($I, 'DELETE', ['apikey' => $I->haveUser()->api_key, 'id' => 'abc']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['id' => 'array'], '$.error');
    }

    public function rejectsOtherMethods(ApiTester $I): void
    {
        $I->sendPut('/api/v1/battle');
        $I->seeResponseCodeIs(HttpCode::METHOD_NOT_ALLOWED);
    }

    public function returnsUsers(ApiTester $I): void
    {
        $user = $I->haveUser('battle_owner');
        $this->sendBattle($I, 'POST', $this->payload($user));

        $I->sendGet('/api/v1/user', ['screen_name' => 'battle_owner']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson(['screen_name' => 'battle_owner', 'latest_battle' => null]);

        // The users who have posted in the last 60 days
        $I->sendGet('/api/v1/user');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertContains('battle_owner', $I->grabDataFromResponseByJsonPath('$[*].screen_name'));
    }

    public function returnsErrorForUnknownUser(ApiTester $I): void
    {
        $I->sendGet('/api/v1/user', ['screen_name' => 'no_such_user']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson(['error' => ['screen_name' => ['not found']]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(?User $user = null): array
    {
        $payload = Json::decode(
            (string)file_get_contents(codecept_data_dir('api/v1/battle/gachi-area.json')),
        );
        if (!is_array($payload)) {
            throw new RuntimeException('The payload is not an object');
        }

        return $user !== null ? [...$payload, 'apikey' => $user->api_key] : $payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function sendBattle(ApiTester $I, string $method, array $payload): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->send($method, '/api/v1/battle', Json::encode($payload));
    }

    private function grabBattleId(ApiTester $I): int
    {
        $id = $I->grabDataFromResponseByJsonPath('$.id')[0] ?? null;
        $I->assertTrue(is_int($id));
        return (int)$id;
    }

    private function countBattles(User $user): int
    {
        return (int)Battle::find()
            ->andWhere(['user_id' => $user->id])
            ->count();
    }
}
