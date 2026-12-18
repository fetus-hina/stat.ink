<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use DateTimeImmutable;
use Override;
use Yii;
use app\components\helpers\AppParams;
use app\components\helpers\appParams\CloudflareTurnstile;
use app\components\helpers\appParams\GitRevision;
use app\components\helpers\appParams\OAuthClient;
use app\enums\LeptonMode;
use yii\base\InvalidConfigException;

final class AppParamsTest extends Unit
{
    /**
     * @var array<mixed>
     */
    private array $savedParams;

    #[Override]
    protected function _before(): void
    {
        $this->savedParams = Yii::$app->params;
    }

    #[Override]
    protected function _after(): void
    {
        Yii::$app->params = $this->savedParams;
    }

    #[DataProvider('flagProvider')]
    public function testFlags(mixed $value, bool $expected): void
    {
        foreach (['useAvatarStatsInk', 'useImgStatInk', 'useS3ImgGen'] as $key) {
            $this->setParams($value === null ? [] : [$key => $value]);
            $this->assertSame($expected, AppParams::$key(), $key);
        }
    }

    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function flagProvider(): array
    {
        return [
            'true' => [true, true],
            'false' => [false, false],
            'missing' => [null, false],
            'truthy, not a bool' => [1, false],
        ];
    }

    public function testAssetRevision(): void
    {
        $this->setParams(['assetRevision' => 'abc']);
        $this->assertSame('abc', AppParams::assetRevision());

        $this->setParams(['assetRevision' => '']);
        $this->assertNull(AppParams::assetRevision());

        $this->setParams(['assetRevision' => null]);
        $this->assertNull(AppParams::assetRevision());
    }

    public function testGitRevision(): void
    {
        $this->setParams(['gitRevision' => [
            'longHash' => 'a6438508035c39da236f4819719c26e35d76d271',
            'shortHash' => 'a64385080',
            'lastCommitted' => '2026-12-07T16:08:47+09:00',
            'tags' => [],
        ],
        ]);
        $revision = AppParams::gitRevision();
        $this->assertInstanceOf(GitRevision::class, $revision);
        $this->assertSame('a6438508035c39da236f4819719c26e35d76d271', $revision->longHash);
        $this->assertSame('a64385080', $revision->shortHash);
        $this->assertEquals(new DateTimeImmutable('2026-12-07T16:08:47+09:00'), $revision->lastCommitted);
    }

    public function testGitRevisionWithoutCommitTime(): void
    {
        foreach ([null, '', 'not a date'] as $lastCommitted) {
            $this->setParams(['gitRevision' => [
                'longHash' => 'a6438508035c39da236f4819719c26e35d76d271',
                'shortHash' => 'a64385080',
                'lastCommitted' => $lastCommitted,
            ],
            ]);
            $this->assertNull(AppParams::gitRevision()?->lastCommitted);
        }
    }

    public function testGitRevisionMissing(): void
    {
        // config/git-revision.php is generated at deployment and may be absent
        $this->setParams(['gitRevision' => null]);
        $this->assertNull(AppParams::gitRevision());

        $this->setParams(['gitRevision' => ['shortHash' => 'a64385080']]);
        $this->assertNull(AppParams::gitRevision());
    }

    public function testGitRevisionWithoutShortHash(): void
    {
        // The long hash alone identifies the revision, e.g. in the cache keys
        $this->setParams(['gitRevision' => ['longHash' => 'a6438508035c39da236f4819719c26e35d76d271']]);
        $revision = AppParams::gitRevision();
        $this->assertSame('a6438508035c39da236f4819719c26e35d76d271', $revision?->longHash);
        $this->assertSame('a64385080', $revision?->shortHash);
    }

    public function testDiscordInviteCode(): void
    {
        $this->setParams(['discordInviteCode' => 'abc']);
        $this->assertSame('abc', AppParams::discordInviteCode());

        $this->setParams([]);
        $this->assertNull(AppParams::discordInviteCode());
    }

    public function testNotifyEmail(): void
    {
        $this->setParams(['notifyEmail' => 'noreply@example.com']);
        $this->assertSame('noreply@example.com', AppParams::notifyEmail());

        $this->setParams([]);
        $this->expectException(InvalidConfigException::class);
        AppParams::notifyEmail();
    }

    public function testMinimumPhp(): void
    {
        $this->setParams(['minimumPHP' => '8.4.0']);
        $this->assertSame('8.4.0', AppParams::minimumPhp());

        $this->setParams([]);
        $this->assertSame('7.1.0', AppParams::minimumPhp());
    }

    public function testAgentRequirement(): void
    {
        $this->setParams(['agentRequirements' => [
            'splatoon3' => ['s3s' => 'v0.5.1', 's3sits' => '0.4.1'],
        ],
        ]);
        $this->assertSame('v0.5.1', AppParams::agentRequirement('splatoon3', 's3s'));
        $this->assertSame('0.4.1', AppParams::agentRequirement('splatoon3', 's3sits'));
        $this->assertNull(AppParams::agentRequirement('splatoon3', 'unknown'));
        $this->assertNull(AppParams::agentRequirement('splatoon2', 's3s'));
    }

    public function testCloudflareTurnstile(): void
    {
        $this->setParams(['cloudflareTurnstile' => ['siteKey' => 'site', 'secretKey' => 'secret']]);
        $this->assertEquals(new CloudflareTurnstile('site', 'secret'), AppParams::cloudflareTurnstile());
    }

    #[DataProvider('turnstileNotConfiguredProvider')]
    public function testCloudflareTurnstileNotConfigured(mixed $value): void
    {
        $this->setParams(['cloudflareTurnstile' => $value]);
        $this->expectException(InvalidConfigException::class);
        AppParams::cloudflareTurnstile();
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function turnstileNotConfiguredProvider(): array
    {
        return [
            'missing' => [null],
            'empty' => [[]],
            'without the secret key' => [['siteKey' => 'site']],
            'with an empty secret key' => [['siteKey' => 'site', 'secretKey' => '']],
        ];
    }

    public function testOAuthClients(): void
    {
        $this->setParams([
            'discord' => ['read_enabled' => true, 'client_id' => 'd-id', 'client_secret' => 'd-secret'],
            'google' => ['read_enabled' => false, 'client_id' => 'g-id', 'client_secret' => 'g-secret'],
            'twitter' => ['read_enabled' => true, 'consumer_key' => 't-key', 'consumer_secret' => 't-secret'],
        ]);
        $this->assertEquals(new OAuthClient(true, 'd-id', 'd-secret'), AppParams::discord());
        $this->assertEquals(new OAuthClient(false, 'g-id', 'g-secret'), AppParams::google());
        $this->assertEquals(new OAuthClient(true, 't-key', 't-secret'), AppParams::twitter());
    }

    public function testOAuthClientWithoutCredentials(): void
    {
        // Enabled only when it can be used
        $this->setParams([
            'discord' => ['read_enabled' => true, 'client_id' => '', 'client_secret' => ''],
        ]);
        $this->assertFalse(AppParams::discord()->enabled);
        $this->assertFalse(AppParams::google()->enabled);
    }

    public function testLepton(): void
    {
        $this->setParams(['lepton' => ['bin' => '/usr/bin/lepton', 'mode' => 'both']]);
        $this->assertSame(LeptonMode::Both, AppParams::leptonMode());
        $this->assertSame('/usr/bin/lepton', AppParams::leptonBin());

        $this->setParams(['lepton' => ['bin' => '', 'mode' => 'unknown']]);
        $this->assertSame(LeptonMode::None, AppParams::leptonMode());
        $this->assertNull(AppParams::leptonBin());

        $this->setParams([]);
        $this->assertSame(LeptonMode::None, AppParams::leptonMode());
        $this->assertNull(AppParams::leptonBin());
    }

    /**
     * @param array<string, mixed> $params
     */
    private function setParams(array $params): void
    {
        Yii::$app->params = $params;
    }
}
