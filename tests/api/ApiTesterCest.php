<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\api;

use ApiTester;
use Codeception\Util\HttpCode;
use app\models\User;

/**
 * The helpers of ApiTester, which the other tests rely on
 */
final class ApiTesterCest
{
    public function haveUserCreatesUserWithApiKey(ApiTester $I): void
    {
        $user = $I->haveUser('api_tester');

        $I->assertSame('api_tester', $user->screen_name);
        $I->assertNotSame('', $user->api_key);
        $I->assertNotNull(User::findOne(['screen_name' => 'api_tester']));
    }

    public function haveUserCreatesDistinctUsers(ApiTester $I): void
    {
        $a = $I->haveUser('api_tester_a');
        $b = $I->haveUser('api_tester_b');

        $I->assertNotSame($a->id, $b->id);
        $I->assertNotSame($a->api_key, $b->api_key);
    }

    public function amAuthenticatedAsSendsApiKey(ApiTester $I): void
    {
        $user = $I->haveUser();

        $I->sendGet('/api/v3/s3s/uuid-list');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);

        $I->amAuthenticatedAs($user);
        $I->sendGet('/api/v3/s3s/uuid-list');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseEquals('[]');
    }
}
