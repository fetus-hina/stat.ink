<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\behaviors;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\behaviors\KillRateBehavior;
use app\components\behaviors\KillRatioBehavior;
use yii\base\DynamicModel;
use yii\base\ModelEvent;
use yii\db\BaseActiveRecord;

use function array_keys;

final class KillRatioBehaviorTest extends Unit
{
    private function model(?int $kill, ?int $death): DynamicModel
    {
        $model = new DynamicModel(['kill' => $kill, 'death' => $death, 'kill_ratio' => null, 'kill_rate' => null]);
        $model->attachBehavior('ratio', KillRatioBehavior::class);
        $model->attachBehavior('rate', KillRateBehavior::class);
        return $model;
    }

    /**
     * @return array<string, array{int|null, int|null, float|null, float|int|null}>
     */
    public static function countsProvider(): array
    {
        return [
            'kills and deaths' => [5, 3, 1.67, 62.5],
            'no deaths' => [4, 0, 99.99, 100],
            'no kills' => [0, 2, 0.0, 0],
            'nothing' => [0, 0, null, null],
            'unknown kills' => [null, 2, null, null],
            'unknown deaths' => [3, null, null, null],
        ];
    }

    #[DataProvider('countsProvider')]
    public function testFillsTheRatioAndTheRate(?int $kill, ?int $death, ?float $ratio, float|int|null $rate): void
    {
        $model = $this->model($kill, $death);
        $model->trigger(BaseActiveRecord::EVENT_BEFORE_INSERT, new ModelEvent());

        $this->assertSame($ratio, $model->kill_ratio);
        $this->assertSame($rate, $model->kill_rate);
    }

    public function testFillsOnInsertAndUpdate(): void
    {
        // An update of a model without changes is skipped, which a DynamicModel cannot have
        $events = [BaseActiveRecord::EVENT_BEFORE_INSERT, BaseActiveRecord::EVENT_BEFORE_UPDATE];
        $this->assertSame($events, array_keys(new KillRatioBehavior()->attributes));
        $this->assertSame($events, array_keys(new KillRateBehavior()->attributes));
    }
}
