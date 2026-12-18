<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\api\v3;

use ApiTester;
use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Codeception\Util\HttpCode;

use function array_keys;
use function array_slice;
use function count;
use function sort;
use function usort;
use function version_compare;

/**
 * The master data API of v3, which needs no authentication
 */
final class MasterDataCest
{
    /**
     * Each item of the endpoints has "name", the names in the locales
     */
    #[DataProvider('endpoints')]
    public function returnsNamesInEnglishAndJapanese(ApiTester $I, Example $example): void
    {
        $I->sendGet((string)$example['path']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->seeHttpHeader('Content-Type', 'application/json; charset=UTF-8');

        $names = $I->grabDataFromResponseByJsonPath('$[*].name');
        $I->assertNotEmpty($names);
        foreach ($names as $name) {
            $I->assertIsArray($name);
            $keys = array_keys($name);
            sort($keys);
            $I->assertSame(['en_US', 'ja_JP'], $keys);
        }
    }

    #[DataProvider('endpoints')]
    public function returnsNamesInAllLocalesWithFull(ApiTester $I, Example $example): void
    {
        $I->sendGet((string)$example['path'], ['full' => 1]);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();

        $names = $I->grabDataFromResponseByJsonPath('$[*].name');
        $I->assertNotEmpty($names);
        foreach ($names as $name) {
            $I->assertIsArray($name);
            $I->assertArrayHasKey('en_US', $name);
            $I->assertArrayHasKey('ja_JP', $name);
            $I->assertArrayHasKey('de_DE', $name);
            $I->assertArrayHasKey('zh_TW', $name);
        }
    }

    #[DataProvider('endpoints')]
    public function rejectsPost(ApiTester $I, Example $example): void
    {
        $I->sendPost((string)$example['path']);
        $I->seeResponseCodeIs(HttpCode::METHOD_NOT_ALLOWED);
    }

    /**
     * @return array<string, array{path: string}>
     */
    protected function endpoints(): array
    {
        return [
            'ability' => ['path' => '/api/v3/ability'],
            'lobby' => ['path' => '/api/v3/lobby'],
            'rank' => ['path' => '/api/v3/rank'],
            'rule' => ['path' => '/api/v3/rule'],
            'salmon weapon' => ['path' => '/api/v3/salmon/weapon'],
            'stage' => ['path' => '/api/v3/stage'],
            'version' => ['path' => '/api/v3/version'],
            'weapon' => ['path' => '/api/v3/weapon'],
        ];
    }

    public function weapon(ApiTester $I): void
    {
        $I->sendGet('/api/v3/weapon');
        $I->seeResponseMatchesJsonType(
            [
                'key' => 'string',
                'aliases' => 'array',
                'type' => ['key' => 'string', 'aliases' => 'array', 'name' => 'array'],
                'name' => 'array',
                'matching_range' => 'float|integer|null',
                'main' => 'string|null',
                'sub' => 'array|null',
                'special' => 'array|null',
                'reskin_of' => 'string|null',
            ],
            '$[*]',
        );
        $I->seeResponseContainsJson([
            'key' => '52gal',
            'type' => ['key' => 'shooter'],
            'name' => ['en_US' => '.52 Gal', 'ja_JP' => '.52ガロン'],
            'sub' => ['key' => 'splashshield'],
            'special' => ['key' => 'megaphone51'],
        ]);
    }

    public function stage(ApiTester $I): void
    {
        $I->sendGet('/api/v3/stage');
        $I->seeResponseMatchesJsonType(
            [
                'key' => 'string',
                'aliases' => 'array',
                'name' => 'array',
                'short_name' => 'array',
                'area' => 'integer|null',
                'release_at' => 'array|null',
            ],
            '$[*]',
        );
        $I->seeResponseContainsJson([
            'key' => 'yunohana',
            'name' => ['en_US' => 'Scorch Gorge', 'ja_JP' => 'ユノハナ大渓谷'],
            'release_at' => ['time' => 1662649200, 'iso8601' => '2022-09-08T15:00:00+00:00'],
        ]);
    }

    public function rule(ApiTester $I): void
    {
        $I->sendGet('/api/v3/rule');
        $I->seeResponseMatchesJsonType(
            [
                'key' => 'string',
                'aliases' => 'array',
                'name' => 'array',
                'short_name' => 'array',
            ],
            '$[*]',
        );
        $this->seeKeysInOrder($I, ['nawabari', 'area', 'yagura', 'hoko', 'asari', 'tricolor']);
    }

    public function lobby(ApiTester $I): void
    {
        $I->sendGet('/api/v3/lobby');
        $I->seeResponseMatchesJsonType(['key' => 'string', 'name' => 'array'], '$[*]');
        $this->seeKeysInOrder($I, ['regular', 'bankara_challenge', 'bankara_open', 'xmatch', 'event']);
    }

    public function rank(ApiTester $I): void
    {
        $I->sendGet('/api/v3/rank');
        $I->seeResponseMatchesJsonType(['key' => 'string', 'name' => 'array'], '$[*]');
        $this->seeKeysInOrder($I, ['c-', 'c', 'c+', 'b-', 'b', 'b+', 'a-', 'a', 'a+', 's', 's+']);
    }

    public function ability(ApiTester $I): void
    {
        $I->sendGet('/api/v3/ability');
        $I->seeResponseMatchesJsonType(
            ['key' => 'string', 'name' => 'array', 'primary_only' => 'boolean'],
            '$[*]',
        );
        $I->seeResponseContainsJson(['key' => 'ink_saver_main', 'primary_only' => false]);
        $I->seeResponseContainsJson(['key' => 'opening_gambit', 'primary_only' => true]);
    }

    public function version(ApiTester $I): void
    {
        $I->sendGet('/api/v3/version');
        $I->seeResponseMatchesJsonType(['tag' => 'string', 'name' => 'array', 'versions' => 'array'], '$[*]');
        $I->seeResponseMatchesJsonType(
            ['tag' => 'string', 'name' => 'array', 'release_at' => ['time' => 'integer', 'iso8601' => 'string']],
            '$[*].versions[*]',
        );

        // The newest version group comes first
        $tags = $I->grabDataFromResponseByJsonPath('$[*].tag');
        $sorted = $tags;
        usort($sorted, static fn (mixed $a, mixed $b): int => version_compare((string)$b, (string)$a));
        $I->assertSame($sorted, $tags);
        $I->assertContains('2.0', $tags);

        // The placeholder group of the unknown versions is hidden
        $I->assertNotContains('0.0', $tags);
    }

    public function salmonWeapon(ApiTester $I): void
    {
        $I->sendGet('/api/v3/salmon/weapon');
        $I->seeResponseMatchesJsonType(['key' => 'string', 'aliases' => 'array', 'name' => 'array'], '$[*]');
        $I->seeResponseContainsJson([
            'key' => '52gal',
            'name' => ['en_US' => '.52 Gal', 'ja_JP' => '.52ガロン'],
        ]);
    }

    /**
     * Sees the keys at the head of the list, in the order
     *
     * @param list<string> $expected
     */
    private function seeKeysInOrder(ApiTester $I, array $expected): void
    {
        $keys = $I->grabDataFromResponseByJsonPath('$[*].key');
        $I->assertGreaterThanOrEqual(count($expected), count($keys));
        $I->assertSame($expected, array_slice($keys, 0, count($expected)));
    }
}
