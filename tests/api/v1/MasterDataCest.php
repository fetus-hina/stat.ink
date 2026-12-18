<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\api\v1;

use ApiTester;
use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Codeception\Util\HttpCode;
use RuntimeException;
use app\models\Map;
use app\models\Rule;
use app\models\StatWeaponMapTrend;
use app\models\Weapon;

use function array_unique;
use function array_values;

/**
 * The master data API of v1 (Splatoon), which needs no authentication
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

        $I->assertContains($example['key'], $I->grabDataFromResponseByJsonPath('$[*].key'));
        $names = $I->grabDataFromResponseByJsonPath('$[*].name');
        $I->assertNotEmpty($names);
        foreach ($names as $name) {
            $I->assertIsArray($name);
            $I->assertArrayHasKey('en_US', $name);
            $I->assertArrayHasKey('ja_JP', $name);
        }
    }

    public function returnsRulesWithModes(ApiTester $I): void
    {
        $I->sendGet('/api/v1/rule');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson([
            ['key' => 'nawabari', 'mode' => ['key' => 'regular']],
            ['key' => 'area', 'mode' => ['key' => 'gachi']],
        ]);
    }

    #[DataProvider('filters')]
    public function filtersList(ApiTester $I, Example $example): void
    {
        $I->sendGet((string)$example['path'], [(string)$example['param'] => $example['value']]);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        $I->assertSame(
            [$example['value']],
            array_values(array_unique($I->grabDataFromResponseByJsonPath((string)$example['jsonPath']))),
        );
        $I->assertContains($example['key'], $I->grabDataFromResponseByJsonPath('$[*].key'));
    }

    #[DataProvider('filters')]
    public function rejectsUnknownFilter(ApiTester $I, Example $example): void
    {
        $I->sendGet((string)$example['path'], [(string)$example['param'] => 'no_such_key']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseIsJson();
        $I->seeResponseMatchesJsonType([(string)$example['param'] => 'array'], '$.error');
    }

    /**
     * The weapons are ranked by their battles, and the ties share the rank
     */
    public function returnsWeaponTrends(ApiTester $I): void
    {
        $rule = Rule::findOne(['key' => 'area']) ?? throw new RuntimeException('No rule');
        $map = Map::findOne(['key' => 'arowana']) ?? throw new RuntimeException('No map');
        foreach (['wakaba' => 4, 'sshooter' => 1, 'sshooter_collabo' => 1] as $key => $battles) {
            $weapon = Weapon::findOne(['key' => $key]) ?? throw new RuntimeException('No weapon');
            $I->haveRecord(StatWeaponMapTrend::class, [
                'rule_id' => $rule->id,
                'map_id' => $map->id,
                'weapon_id' => $weapon->id,
                'battles' => $battles,
            ]);
        }

        $I->sendGet('/api/v1/weapon-trends', ['rule' => 'area', 'map' => 'arowana']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->assertSame([1, 2, 2], $I->grabDataFromResponseByJsonPath('$[*].rank'));
        // The percentages have one fractional digit
        $I->assertStringContainsString('"use_pct": 66.7,', $I->grabResponse());
        $I->assertSame([66.7, 16.7, 16.7], $I->grabDataFromResponseByJsonPath('$[*].use_pct'));
        $I->assertSame('wakaba', $I->grabDataFromResponseByJsonPath('$[0].weapon.key')[0]);

        $I->sendGet('/api/v1/weapon-trends', ['rule' => 'nawabari', 'map' => 'arowana']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame('[]', $I->grabResponse());
    }

    public function rejectsWeaponTrendsWithoutRuleAndMap(ApiTester $I): void
    {
        $I->sendGet('/api/v1/weapon-trends');
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['rule' => 'array', 'map' => 'array'], '$.error');

        $I->sendGet('/api/v1/weapon-trends', ['rule' => 'no_such_rule', 'map' => 'arowana']);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['rule' => 'array'], '$.error');
    }

    public function rejectsPost(ApiTester $I): void
    {
        $I->sendPost('/api/v1/weapon');
        $I->seeResponseCodeIs(HttpCode::METHOD_NOT_ALLOWED);
    }

    /**
     * @return list<array{path: string, key: string}>
     */
    protected function lists(): array
    {
        return [
            ['path' => '/api/v1/weapon', 'key' => 'wakaba'],
            ['path' => '/api/v1/map', 'key' => 'arowana'],
            ['path' => '/api/v1/rule', 'key' => 'area'],
            ['path' => '/api/v1/gear', 'key' => 'white_headband'],
            ['path' => '/api/v1/death-reason', 'key' => 'splashbomb'],
        ];
    }

    /**
     * @return list<array{path: string, param: string, value: string, jsonPath: string, key: string}>
     */
    protected function filters(): array
    {
        return [
            [
                'path' => '/api/v1/weapon',
                'param' => 'type',
                'value' => 'shooter',
                'jsonPath' => '$[*].type.key',
                'key' => 'wakaba',
            ],
            [
                'path' => '/api/v1/weapon',
                'param' => 'sub',
                'value' => 'splashbomb',
                'jsonPath' => '$[*].sub.key',
                'key' => 'wakaba',
            ],
            [
                'path' => '/api/v1/gear',
                'param' => 'type',
                'value' => 'shoes',
                'jsonPath' => '$[*].type.key',
                'key' => 'cream_basics',
            ],
            [
                'path' => '/api/v1/death-reason',
                'param' => 'type',
                'value' => 'sub',
                'jsonPath' => '$[*].type.key',
                'key' => 'splashbomb',
            ],
        ];
    }
}
