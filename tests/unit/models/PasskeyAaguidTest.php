<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\enums\PasskeyAaguidSource;
use app\models\PasskeyAaguid;

final class PasskeyAaguidTest extends Unit
{
    /**
     * @return array<string, array{string|null, bool}>
     */
    public static function sourceProvider(): array
    {
        return [
            'community' => [PasskeyAaguidSource::Community->value, true],
            'cmds' => [PasskeyAaguidSource::Cmds->value, true],
            'unknown' => ['unknown', false],
            // The default value is filled in
            'empty' => [null, true],
        ];
    }

    #[DataProvider('sourceProvider')]
    public function testSourceIsOneOfTheSources(?string $source, bool $valid): void
    {
        $model = new PasskeyAaguid(['source' => $source]);

        $this->assertSame($valid, $model->validate(['source']));
    }

    public function testSourceDefaultsToCommunity(): void
    {
        $model = new PasskeyAaguid();
        $model->validate(['source']);

        $this->assertSame(PasskeyAaguidSource::Community->value, $model->source);
    }
}
