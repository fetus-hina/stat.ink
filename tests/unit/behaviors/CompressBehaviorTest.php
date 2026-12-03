<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\behaviors;

use Codeception\Test\Unit;
use app\components\behaviors\CompressBehavior;
use yii\base\DynamicModel;

use function str_repeat;
use function str_starts_with;

final class CompressBehaviorTest extends Unit
{
    private function model(mixed $value): DynamicModel
    {
        $model = new DynamicModel(['events' => $value]);
        $model->attachBehavior('compress', [
            'class' => CompressBehavior::class,
            'attribute' => 'events',
        ]);
        return $model;
    }

    private function behavior(DynamicModel $model): CompressBehavior
    {
        $behavior = $model->getBehavior('compress');
        $this->assertInstanceOf(CompressBehavior::class, $behavior);
        return $behavior;
    }

    public function testCompressAndDecompress(): void
    {
        $json = '[{"at":1,"type":"dead"}' . str_repeat(',{"at":2,"type":"killed"}', 20) . ']';
        $model = $this->model($json);

        $this->behavior($model)->compress();
        $this->assertIsString($model->events);
        $this->assertTrue(str_starts_with($model->events, CompressBehavior::PREFIX_GZIP));

        $this->behavior($model)->decompress();
        $this->assertSame($json, $model->events);
    }

    public function testKeepsShortJson(): void
    {
        // Compression would make it longer
        $model = $this->model('[{}]');
        $this->behavior($model)->compress();
        $this->assertSame('[{}]', $model->events);
    }

    public function testKeepsOtherValues(): void
    {
        foreach ([null, '', 'plain text', 'gz-not-base64!'] as $value) {
            $model = $this->model($value);
            $this->behavior($model)->compress();
            $this->behavior($model)->decompress();
            $this->assertSame($value, $model->events);
        }
    }
}
