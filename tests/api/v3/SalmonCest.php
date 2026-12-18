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
use app\models\Salmon3;
use app\models\User;
use yii\helpers\Json;

use function codecept_data_dir;
use function file_get_contents;
use function is_array;
use function msgpack_pack;

/**
 * The Salmon Run API of v3 (/api/v3/salmon), which s3s uses
 */
final class SalmonCest
{
    private const string CLIENT_UUID = '3c1f9e2a-7b4d-4e8f-a6c5-1d2e3f4a5b6c';

    public function rejectsPostWithoutToken(ApiTester $I): void
    {
        $this->postJob($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function rejectsPostWithInvalidToken(ApiTester $I): void
    {
        $I->amBearerAuthenticated('invalid-api-key');
        $this->postJob($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function rejectsInvalidJob(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $payload = $this->payload();
        unset($payload['big_run']);
        $this->postJob($I, [...$payload, 'stage' => 'no_such_stage']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseIsJson();
        $I->seeResponseMatchesJsonType(['big_run' => 'string', 'stage' => 'string'], '$.error');
        $I->assertSame(0, $this->countJobs($user));
    }

    public function validatesWithoutSavingInTestMode(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $this->postJob($I, [...$this->payload(), 'test' => 'yes']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(['error' => null], Json::decode($I->grabResponse()));
        $I->assertSame(0, $this->countJobs($user));

        $this->postJob($I, [...$this->payload(), 'test' => 'yes', 'stage' => 'no_such_stage']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['stage' => 'string'], '$.error');
    }

    public function limitsDangerRate(ApiTester $I): void
    {
        $I->amAuthenticatedAs($I->haveUser());

        $payload = [...$this->payload(), 'test' => 'yes'];
        $waves = TypeHelper::array($payload['waves']);
        $wave = TypeHelper::array($waves[0]);

        $this->postJob($I, [...$payload, 'danger_rate' => 333.3]);
        $I->seeResponseCodeIs(HttpCode::OK);

        $this->postJob($I, [...$payload, 'danger_rate' => 333.4]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['danger_rate' => 'string'], '$.error');

        $waves[0] = [...$wave, 'danger_rate' => 333.3];
        $this->postJob($I, [...$payload, 'waves' => $waves]);
        $I->seeResponseCodeIs(HttpCode::OK);

        $waves[0] = [...$wave, 'danger_rate' => 333.4];
        $this->postJob($I, [...$payload, 'waves' => $waves]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['waves' => 'string'], '$.error');
    }

    public function createsJob(ApiTester $I): void
    {
        $user = $I->haveUser('job_owner');
        $I->amAuthenticatedAs($user);

        $this->postJob($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeResponseIsJson();

        $id = $this->grabJobId($I);
        $I->seeHttpHeader('Location', "http://localhost/@job_owner/salmon3/{$id}");
        $I->seeHttpHeader('X-Api-Location', "http://localhost/api/v3/salmon/{$id}");
        $I->seeHttpHeader('X-User-Screen-Name', 'job_owner');
        $I->seeResponseContainsJson([
            'id' => $id,
            'uuid' => self::CLIENT_UUID,
            'user' => ['screen_name' => 'job_owner'],
            'private' => false,
            'big_run' => false,
            'eggstra_work' => false,
            'stage' => ['key' => 'dam'],
            'clear_waves' => 3,
            'fail_reason' => null,
            'king_smell' => 3,
            'king_salmonid' => ['key' => 'yokozuna'],
            'clear_extra' => true,
            'title_before' => ['key' => 'profreshional_1'],
            'title_exp_before' => 400,
            'title_after' => ['key' => 'profreshional_1'],
            'title_exp_after' => 420,
            'golden_eggs' => 120,
            'power_eggs' => 4000,
            'job_score' => 240,
            'game_version' => ['tag' => '12.0.1'],
            'user_agent' => [
                'name' => 's3s',
                'version' => 'v0.7.1',
                'variables' => ['Upload Mode' => 'Monitoring'],
            ],
            'automated' => true,
            'start_at' => ['time' => 1796040000],
            'end_at' => ['time' => 1796040480],
        ]);

        // The numeric columns are numbers of JSON, not strings
        $I->seeResponseMatchesJsonType(['danger_rate' => 'integer|float', 'job_rate' => 'integer|float']);
        $I->assertEquals([200], $I->grabDataFromResponseByJsonPath('$.danger_rate'));
        $I->assertEquals([2.5], $I->grabDataFromResponseByJsonPath('$.job_rate'));

        $I->assertCount(4, $I->grabDataFromResponseByJsonPath('$.waves[*]'));
        $I->seeResponseContainsJson([
            'waves' => [
                [
                    'tide' => ['key' => 'high'],
                    'event' => ['key' => 'rush'],
                    'golden_quota' => 23,
                    'golden_delivered' => 40,
                    'golden_appearances' => 60,
                    'special_uses' => ['jetpack' => ['count' => 1]],
                ],
            ],
        ]);

        $I->assertCount(4, $I->grabDataFromResponseByJsonPath('$.players[*]'));
        $I->seeResponseContainsJson([
            'players' => [
                [
                    'me' => true,
                    'name' => 'Alpha',
                    'number' => '1001',
                    'uniform' => ['key' => 'orange'],
                    'special' => ['key' => 'nicedama'],
                    'weapons' => [
                        ['key' => 'sshooter'],
                        ['key' => 'splatroller'],
                        ['key' => 'splatcharger'],
                        ['key' => 'wakaba'],
                    ],
                    'golden_eggs' => 32,
                    'species' => ['key' => 'inkling'],
                ],
            ],
        ]);

        $I->seeResponseContainsJson([
            'bosses' => [
                'bakudan' => ['appearances' => 5, 'defeated' => 5, 'defeated_by_me' => 2],
                'tower' => ['appearances' => 3, 'defeated' => 2, 'defeated_by_me' => 0],
            ],
        ]);

        $I->assertSame(1, $this->countJobs($user));
    }

    /**
     * s3s posts the jobs that it does not find in the uuid-list, and may post the same job again
     */
    public function returnsSameJobForSameUuid(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $this->postJob($I, $this->payload());
        $id = $this->grabJobId($I);

        $this->postJob($I, $this->payload());
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeHttpHeader('X-Battle-ID', $id);

        $I->assertSame(1, $this->countJobs($user));
    }

    public function createsJobOfEachUserForSameUuid(ApiTester $I): void
    {
        $alice = $I->haveUser('alice');
        $bob = $I->haveUser('bob');

        $I->amAuthenticatedAs($alice);
        $this->postJob($I, $this->payload());
        $aliceJob = $this->grabJobId($I);

        $I->amAuthenticatedAs($bob);
        $this->postJob($I, $this->payload());
        $I->assertNotSame($aliceJob, $this->grabJobId($I));

        $I->assertSame(1, $this->countJobs($alice));
        $I->assertSame(1, $this->countJobs($bob));
    }

    public function acceptsPut(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPut('/api/v3/salmon', Json::encode($this->payload()));
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeResponseContainsJson(['uuid' => self::CLIENT_UUID]);
        $I->assertSame(1, $this->countJobs($user));
    }

    public function acceptsMessagePack(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $I->haveHttpHeader('Content-Type', 'application/x-msgpack');
        $I->sendPost('/api/v3/salmon', msgpack_pack($this->payload()));
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeResponseContainsJson([
            'uuid' => self::CLIENT_UUID,
            'stage' => ['key' => 'dam'],
        ]);
        $I->assertSame(1, $this->countJobs($user));
    }

    public function returnsJob(ApiTester $I): void
    {
        $user = $I->haveUser('job_owner');
        $I->amAuthenticatedAs($user);
        $this->postJob($I, [...$this->payload(), 'private_note' => 'private']);
        $id = $this->grabJobId($I);

        $I->sendGet("/api/v3/salmon/{$id}");
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeHttpHeader('Access-Control-Allow-Origin', '*');
        $I->seeResponseContainsJson([
            'id' => $id,
            'uuid' => self::CLIENT_UUID,
            'user' => ['screen_name' => 'job_owner'],
            'stage' => ['key' => 'dam'],
            'private_note' => 'private',
        ]);
        $I->seeResponseMatchesJsonType(['danger_rate' => 'integer|float', 'job_rate' => 'integer|float']);
    }

    public function hidesPrivateNoteFromOthers(ApiTester $I): void
    {
        $owner = $I->haveUser('job_owner');
        $I->amAuthenticatedAs($owner);
        $this->postJob($I, [...$this->payload(), 'private_note' => 'private']);
        $id = $this->grabJobId($I);

        $I->amAuthenticatedAs($I->haveUser('someone_else'));
        $I->sendGet("/api/v3/salmon/{$id}");
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['id' => $id, 'private_note' => false]);
    }

    public function returnsNotFoundForUnknownJob(ApiTester $I): void
    {
        $I->sendGet('/api/v3/salmon/00000000-0000-4000-8000-000000000000');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function returnsJobsOfUser(ApiTester $I): void
    {
        $user = $I->haveUser('job_owner');
        $I->amAuthenticatedAs($user);
        $this->postJob($I, [...$this->payload(), 'private_note' => 'private']);
        $id = $this->grabJobId($I);

        $I->sendGet('/@job_owner/salmon3.json');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeHttpHeader('Access-Control-Allow-Origin', '*');
        $I->assertSame([$id], $I->grabDataFromResponseByJsonPath('$[*].id'));
        $I->seeResponseContainsJson([['id' => $id, 'private_note' => 'private']]);

        $I->amAuthenticatedAs($I->haveUser('someone_else'));
        $I->sendGet('/@job_owner/salmon3.json');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson([['id' => $id, 'private_note' => false]]);
    }

    public function returnsNotFoundForUnknownUser(ApiTester $I): void
    {
        $I->sendGet('/@no_such_user/salmon3.json');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function listsClientUuidInUuidList(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);
        $this->postJob($I, $this->payload());

        $I->sendGet('/api/v3/salmon/uuid-list');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([self::CLIENT_UUID], Json::decode($I->grabResponse()));
    }

    public function rejectsUuidListWithoutToken(ApiTester $I): void
    {
        $I->sendGet('/api/v3/salmon/uuid-list');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function deletesJob(ApiTester $I): void
    {
        $user = $I->haveUser('job_owner');
        $I->amAuthenticatedAs($user);
        $this->postJob($I, $this->payload());
        $id = $this->grabJobId($I);

        $I->sendDelete("/api/v3/salmon/{$id}");
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
        $I->assertSame(0, $this->countJobs($user));

        $I->sendGet("/api/v3/salmon/{$id}");
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);

        $I->sendGet('/api/v3/salmon/uuid-list');
        $I->assertSame([], Json::decode($I->grabResponse()));

        $I->sendGet('/@job_owner/salmon3.json');
        $I->assertSame([], Json::decode($I->grabResponse()));

        $I->sendDelete("/api/v3/salmon/{$id}");
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function cannotDeleteJobOfOthers(ApiTester $I): void
    {
        $owner = $I->haveUser('job_owner');
        $I->amAuthenticatedAs($owner);
        $this->postJob($I, $this->payload());
        $id = $this->grabJobId($I);

        $I->amAuthenticatedAs($I->haveUser('someone_else'));
        $I->sendDelete("/api/v3/salmon/{$id}");
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        $I->assertSame(1, $this->countJobs($owner));
    }

    public function rejectsDeleteWithoutToken(ApiTester $I): void
    {
        $I->sendDelete('/api/v3/salmon/00000000-0000-4000-8000-000000000000');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function answersPreflightOfPost(ApiTester $I): void
    {
        $I->sendOptions('/api/v3/salmon');
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
        $I->seeHttpHeader('Access-Control-Allow-Origin', '*');
        $I->seeHttpHeader('Access-Control-Allow-Methods', 'GET, HEAD, OPTIONS, POST, PUT');
        $I->seeHttpHeader('Access-Control-Allow-Headers', 'Accept, Authorization, Content-Type, Origin, X-Requested-With');
    }

    public function answersPreflightOfDelete(ApiTester $I): void
    {
        $I->sendOptions('/api/v3/salmon/00000000-0000-4000-8000-000000000000');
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
            (string)file_get_contents(codecept_data_dir('api/v3/salmon/dam.json')),
        );
        if (!is_array($payload)) {
            throw new RuntimeException('The payload is not an object');
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function postJob(ApiTester $I, array $payload): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/v3/salmon', Json::encode($payload));
    }

    private function grabJobId(ApiTester $I): string
    {
        $id = $I->grabHttpHeader('X-Battle-ID');
        $I->assertIsString($id);
        $I->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id);
        return $id;
    }

    private function countJobs(User $user): int
    {
        return (int)Salmon3::find()
            ->andWhere(['user_id' => $user->id, 'is_deleted' => false])
            ->count();
    }
}
