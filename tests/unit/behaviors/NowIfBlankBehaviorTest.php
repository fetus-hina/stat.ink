<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\behaviors;

use Codeception\Test\Unit;
use app\components\behaviors\NowIfBlankBehavior;
use app\components\helpers\db\Now;
use yii\base\DynamicModel;
use yii\base\InvalidConfigException;
use yii\base\ModelEvent;
use yii\db\BaseActiveRecord;
use yii\db\Expression;

final class NowIfBlankBehaviorTest extends Unit
{
    private function insert(mixed $value): mixed
    {
        $model = new DynamicModel(['end_at' => $value]);
        $model->attachBehavior('now', ['class' => NowIfBlankBehavior::class, 'attribute' => 'end_at']);
        $model->trigger(BaseActiveRecord::EVENT_BEFORE_INSERT, new ModelEvent());
        return $model->end_at;
    }

    public function testFillsABlankValueWithNow(): void
    {
        $this->assertInstanceOf(Now::class, $this->insert(null));
        $this->assertInstanceOf(Now::class, $this->insert(''));
    }

    public function testKeepsAValue(): void
    {
        $this->assertSame('2017-07-21T12:34:56+09:00', $this->insert('2017-07-21T12:34:56+09:00'));

        $expression = new Expression('NOW()');
        $this->assertSame($expression, $this->insert($expression));
    }

    public function testRequiresTheAttribute(): void
    {
        $this->expectException(InvalidConfigException::class);

        new NowIfBlankBehavior();
    }
}
