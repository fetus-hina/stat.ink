<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\api\v2;

use ApiTester;
use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Codeception\Util\HttpCode;

use function array_unique;
use function array_values;

/**
 * The master data API of v2 (Splatoon 2), which needs no authentication
 */
final class MasterDataCest
{
    /**
     * Each endpoint returns a list of items that have the key and the names in all the locales
     */
    #[DataProvider('lists')]
    public function returnsList(ApiTester $I, Example $example): void
    {
        $I->sendGet((string)$example['path']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->seeHttpHeader('Content-Type', 'application/json; charset=UTF-8');

        $I->assertContains($example['key'], $I->grabDataFromResponseByJsonPath('$[*].key'));
        $names = $I->grabDataFromResponseByJsonPath('$[*].name');
        $I->assertNotEmpty($names);
        foreach ($names as $name) {
            $I->assertIsArray($name);
            $I->assertArrayHasKey('en_US', $name);
            $I->assertArrayHasKey('ja_JP', $name);
        }
    }

    public function returnsRulesInModes(ApiTester $I): void
    {
        $I->sendGet('/api/v2/rule');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        $I->assertSame(
            ['area', 'yagura', 'hoko', 'asari'],
            array_values(array_unique($I->grabDataFromResponseByJsonPath('$[?(@.key == "gachi")].rules[*].key'))),
        );
        $I->assertSame(['nawabari'], $I->grabDataFromResponseByJsonPath('$[?(@.key == "regular")].rules[*].key'));
    }

    public function filtersGearsByType(ApiTester $I): void
    {
        $I->sendGet('/api/v2/gear', ['type' => 'shoes']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        $I->assertSame(['shoes'], array_values(array_unique($I->grabDataFromResponseByJsonPath('$[*].type.key'))));
        $I->assertContains('banana_basics', $I->grabDataFromResponseByJsonPath('$[*].key'));
    }

    public function rejectsUnknownGearType(ApiTester $I): void
    {
        $I->sendGet('/api/v2/gear', ['type' => 'no_such_type']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseIsJson();
        $I->seeResponseMatchesJsonType(['type' => 'array'], '$.error');
    }

    public function redirectsMapToStage(ApiTester $I): void
    {
        $I->stopFollowingRedirects();

        $I->sendGet('/api/v2/map', ['foo' => 'bar']);
        $I->seeResponseCodeIs(HttpCode::MOVED_PERMANENTLY);
        $I->seeHttpHeader('Location', 'http://localhost/api/v2/stage?foo=bar');

        // A query parameter named 0 does not change the route
        $I->sendGet('/api/v2/map', ['@app']);
        $I->seeResponseCodeIs(HttpCode::MOVED_PERMANENTLY);
        $I->seeHttpHeader('Location', 'http://localhost/api/v2/stage');
    }

    /**
     * The causes of death are an object keyed by the key
     */
    public function returnsCausesOfDeath(ApiTester $I): void
    {
        $I->sendGet('/api/v2/cause-of-death');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        $I->seeResponseContainsJson([
            'sshooter' => [
                'key' => 'sshooter',
                'type' => 'main',
                'related_to' => 'sshooter',
            ],
        ]);
        $I->seeResponseMatchesJsonType(['en_US' => 'string', 'ja_JP' => 'string'], '$.sshooter.name');
    }

    #[DataProvider('lists')]
    public function rejectsPost(ApiTester $I, Example $example): void
    {
        $I->sendPost((string)$example['path']);
        $I->seeResponseCodeIs(HttpCode::METHOD_NOT_ALLOWED);
    }

    /**
     * @return array<string, array{path: string, key: string}>
     */
    protected function lists(): array
    {
        return [
            'weapon' => ['path' => '/api/v2/weapon', 'key' => 'sshooter'],
            'stage' => ['path' => '/api/v2/stage', 'key' => 'battera'],
            'rule' => ['path' => '/api/v2/rule', 'key' => 'gachi'],
            'gear' => ['path' => '/api/v2/gear', 'key' => 'backwards_cap'],
        ];
    }
}
