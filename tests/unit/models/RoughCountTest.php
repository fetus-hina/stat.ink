<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\models\Battle;
use app\models\Battle2;
use app\models\Salmon2;
use app\models\User;

/**
 * Tests getRoughCount() of the models, which reads the ID sequence named after the table
 */
final class RoughCountTest extends Unit
{
    /**
     * @param class-string<Battle|Battle2|Salmon2|User> $modelClass
     */
    #[DataProvider('provideModels')]
    public function testReadsTheIdSequence(string $modelClass): void
    {
        $count = $modelClass::getRoughCount();

        $this->assertIsInt($count);
        $this->assertGreaterThanOrEqual(0, $count);
    }

    /**
     * @return array<string, array{class-string<Battle|Battle2|Salmon2|User>}>
     */
    public static function provideModels(): array
    {
        return [
            'Battle' => [Battle::class],
            'Battle2' => [Battle2::class],
            'Salmon2' => [Salmon2::class],
            'User' => [User::class],
        ];
    }
}
