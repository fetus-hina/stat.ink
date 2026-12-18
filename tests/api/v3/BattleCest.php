<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\api\v3;

use ApiTester;
use Codeception\Util\HttpCode;
use RuntimeException;
use app\components\helpers\TypeHelper;
use app\models\Battle3;
use app\models\User;
use yii\helpers\Json;

use function codecept_data_dir;
use function file_get_contents;
use function is_array;
use function msgpack_pack;

/**
 * The battle API of v3 (/api/v3/battle), which s3s uses
 */
final class BattleCest
{
    private const string CLIENT_UUID = '8a7d5c3e-2f1b-4c6d-9e8f-0a1b2c3d4e5f';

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
        $I->seeResponseMatchesJsonType(['result' => 'string', 'weapon' => 'string'], '$.error');
        $I->assertSame(0, $this->countBattles($user));
    }

    public function validatesWithoutSavingInTestMode(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $this->postBattle($I, [...$this->payload(), 'test' => 'yes']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(['error' => null], Json::decode($I->grabResponse()));
        $I->assertSame(0, $this->countBattles($user));

        $this->postBattle($I, [...$this->payload(), 'test' => 'yes', 'result' => 'unknown']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['result' => 'string'], '$.error');
    }

    public function limitsNumbersOfPlayersMedalsAndSecondaryAbilities(ApiTester $I): void
    {
        $I->amAuthenticatedAs($I->haveUser());

        $payload = [...$this->payload(), 'test' => 'yes'];
        $players = TypeHelper::array($payload['our_team_players']);
        $player = TypeHelper::array($players[0]);
        $medals = ['Top Base Painter', '#1 Splat Zone Guard', 'Most Inked'];
        $abilities = ['ink_saver_main', 'run_speed_up', 'swim_speed_up'];

        // the payload has 4 players in each team
        $this->postBattle($I, [...$payload, 'medals' => $medals]);
        $I->seeResponseCodeIs(HttpCode::OK);

        $this->postBattle($I, [...$payload, 'our_team_players' => [...$players, $player]]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['our_team_players' => 'string'], '$.error');

        $this->postBattle($I, [...$payload, 'medals' => [...$medals, 'Super Jump Spot']]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['medals' => 'string'], '$.error');

        $gears = TypeHelper::array($player['gears']);
        $headgear = TypeHelper::array($gears['headgear']);
        $player['gears'] = [
            ...$gears,
            'headgear' => [...$headgear, 'secondary_abilities' => [...$abilities, 'ink_saver_sub']],
        ];
        $players[0] = $player;
        $this->postBattle($I, [...$payload, 'our_team_players' => $players]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['our_team_players' => 'string'], '$.error');
        $I->seeResponseContains('secondary_abilities');
    }

    public function createsBattle(ApiTester $I): void
    {
        $user = $I->haveUser('battle_owner');
        $I->amAuthenticatedAs($user);

        $this->postBattle($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeResponseIsJson();

        $id = $this->grabBattleId($I);
        $I->seeHttpHeader('Location', "http://localhost/@battle_owner/spl3/{$id}");
        $I->seeHttpHeader('X-Api-Location', "http://localhost/api/v3/battle/{$id}");
        $I->seeHttpHeader('X-User-Screen-Name', 'battle_owner');
        $I->seeHttpHeader('X-Found', '?0');
        $I->seeResponseContainsJson([
            'id' => $id,
            'uuid' => self::CLIENT_UUID,
            'user' => ['screen_name' => 'battle_owner'],
            'lobby' => ['key' => 'regular'],
            'rule' => ['key' => 'nawabari'],
            'stage' => ['key' => 'yunohana'],
            'weapon' => ['key' => 'sshooter'],
            'result' => 'win',
            'knockout' => false,
            'kill' => 6,
            'assist' => 2,
            'kill_or_assist' => 8,
            'death' => 3,
            'special' => 4,
            'inked' => 1350,
            'medals' => ['#1 Splat Zone Guard', 'Top Base Painter'],
            'our_team_color' => 'e4558cff',
            'game_version' => ['tag' => '12.0.1'],
            'user_agent' => [
                'name' => 's3s',
                'version' => 'v0.7.1',
                'variables' => ['Upload Mode' => 'Monitoring'],
            ],
            'automated' => true,
            'start_at' => ['time' => 1796040000],
            'end_at' => ['time' => 1796040185],
        ]);

        // The numeric columns are numbers of JSON, not strings
        $I->assertSame([52.3], $I->grabDataFromResponseByJsonPath('$.our_team_percent'));
        $I->assertSame([44.1], $I->grabDataFromResponseByJsonPath('$.their_team_percent'));
        $I->assertSame([null], $I->grabDataFromResponseByJsonPath('$.third_team_percent'));

        $I->assertCount(4, $I->grabDataFromResponseByJsonPath('$.our_team_members[*]'));
        $I->assertCount(4, $I->grabDataFromResponseByJsonPath('$.their_team_members[*]'));
        $I->seeResponseContainsJson([
            'our_team_members' => [
                [
                    'me' => true,
                    'name' => 'Alpha',
                    'number' => '1001',
                    'weapon' => ['key' => 'sshooter'],
                    'species' => ['key' => 'inkling'],
                    'gears' => [
                        'headgear' => [
                            'primary_ability' => ['key' => 'comeback'],
                            'secondary_abilities' => [
                                ['key' => 'ink_saver_main'],
                                ['key' => 'run_speed_up'],
                                ['key' => 'swim_speed_up'],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $I->assertSame(1, $this->countBattles($user));
    }

    /**
     * s3s posts the battles that it does not find in the uuid-list, and may post the same battle again
     */
    public function returnsSameBattleForSameUuid(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $this->postBattle($I, $this->payload());
        $I->seeHttpHeader('X-Found', '?0');
        $id = $this->grabBattleId($I);

        $this->postBattle($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeHttpHeader('X-Found', '?1');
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
        $I->seeHttpHeader('X-Found', '?0');
        $I->assertNotSame($aliceBattle, $this->grabBattleId($I));

        $I->assertSame(1, $this->countBattles($alice));
        $I->assertSame(1, $this->countBattles($bob));
    }

    public function acceptsPut(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPut('/api/v3/battle', Json::encode($this->payload()));
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeResponseContainsJson(['uuid' => self::CLIENT_UUID]);
        $I->assertSame(1, $this->countBattles($user));
    }

    public function acceptsMessagePack(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $I->haveHttpHeader('Content-Type', 'application/x-msgpack');
        $I->sendPost('/api/v3/battle', msgpack_pack($this->payload()));
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeResponseContainsJson([
            'uuid' => self::CLIENT_UUID,
            'stage' => ['key' => 'yunohana'],
        ]);
        $I->assertSame(1, $this->countBattles($user));
    }

    public function returnsBattle(ApiTester $I): void
    {
        $user = $I->haveUser('battle_owner');
        $I->amAuthenticatedAs($user);
        $this->postBattle($I, [...$this->payload(), 'private_note' => 'private']);
        $id = $this->grabBattleId($I);

        $I->sendGet("/api/v3/battle/{$id}");
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeHttpHeader('Access-Control-Allow-Origin', '*');
        $I->seeResponseContainsJson([
            'id' => $id,
            'uuid' => self::CLIENT_UUID,
            'user' => ['screen_name' => 'battle_owner'],
            'stage' => ['key' => 'yunohana'],
            'private_note' => 'private',
        ]);

        // The numeric columns are numbers of JSON, not strings
        $I->assertSame([52.3], $I->grabDataFromResponseByJsonPath('$.our_team_percent'));
        $I->assertSame([44.1], $I->grabDataFromResponseByJsonPath('$.their_team_percent'));
        $I->assertSame([null], $I->grabDataFromResponseByJsonPath('$.third_team_percent'));
    }

    public function hidesPrivateNoteFromOthers(ApiTester $I): void
    {
        $owner = $I->haveUser('battle_owner');
        $I->amAuthenticatedAs($owner);
        $this->postBattle($I, [...$this->payload(), 'private_note' => 'private']);
        $id = $this->grabBattleId($I);

        $I->amAuthenticatedAs($I->haveUser('someone_else'));
        $I->sendGet("/api/v3/battle/{$id}");
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['id' => $id, 'private_note' => false]);
    }

    public function returnsNotFoundForUnknownBattle(ApiTester $I): void
    {
        $I->sendGet('/api/v3/battle/00000000-0000-4000-8000-000000000000');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function listsClientUuidInUuidList(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);
        $this->postBattle($I, $this->payload());

        $I->sendGet('/api/v3/s3s/uuid-list');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseEquals(Json::encode([self::CLIENT_UUID]));

        $I->sendGet('/api/v3/s3s/uuid-list', ['lobby' => 'regular']);
        $I->seeResponseEquals(Json::encode([self::CLIENT_UUID]));

        $I->sendGet('/api/v3/s3s/uuid-list', ['lobby' => 'xmatch']);
        $I->seeResponseEquals('[]');
    }

    public function deletesBattle(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);
        $this->postBattle($I, $this->payload());
        $id = $this->grabBattleId($I);

        $I->sendDelete("/api/v3/battle/{$id}");
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
        $I->assertSame(0, $this->countBattles($user));

        $I->sendGet("/api/v3/battle/{$id}");
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);

        $I->sendGet('/api/v3/s3s/uuid-list');
        $I->seeResponseEquals('[]');

        $I->sendDelete("/api/v3/battle/{$id}");
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function cannotDeleteBattleOfOthers(ApiTester $I): void
    {
        $owner = $I->haveUser('battle_owner');
        $I->amAuthenticatedAs($owner);
        $this->postBattle($I, $this->payload());
        $id = $this->grabBattleId($I);

        $I->amAuthenticatedAs($I->haveUser('someone_else'));
        $I->sendDelete("/api/v3/battle/{$id}");
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        $I->assertSame(1, $this->countBattles($owner));
    }

    public function rejectsDeleteWithoutToken(ApiTester $I): void
    {
        $I->sendDelete('/api/v3/battle/00000000-0000-4000-8000-000000000000');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function answersPreflightOfPost(ApiTester $I): void
    {
        $I->sendOptions('/api/v3/battle');
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
        $I->seeHttpHeader('Access-Control-Allow-Origin', '*');
        $I->seeHttpHeader('Access-Control-Allow-Methods', 'GET, HEAD, OPTIONS, POST, PUT');
        $I->seeHttpHeader('Access-Control-Allow-Headers', 'Accept, Authorization, Content-Type, Origin, X-Requested-With');
    }

    public function answersPreflightOfDelete(ApiTester $I): void
    {
        $I->sendOptions('/api/v3/battle/00000000-0000-4000-8000-000000000000');
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
        $I->seeHttpHeader('Access-Control-Allow-Origin', '*');
        $I->seeHttpHeader('Access-Control-Allow-Methods', 'DELETE, GET, HEAD, OPTIONS, POST, PUT');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $payload = Json::decode(
            (string)file_get_contents(codecept_data_dir('api/v3/battle/regular-nawabari.json')),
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
        $I->sendPost('/api/v3/battle', Json::encode($payload));
    }

    private function grabBattleId(ApiTester $I): string
    {
        $id = $I->grabHttpHeader('X-Battle-ID');
        $I->assertIsString($id);
        $I->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id);
        return $id;
    }

    private function countBattles(User $user): int
    {
        return (int)Battle3::find()
            ->andWhere(['user_id' => $user->id, 'is_deleted' => false])
            ->count();
    }
}
