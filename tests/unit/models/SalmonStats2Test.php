<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use app\models\SalmonStats2;
use yii\helpers\Json;

/**
 * Tests SalmonStats2::toJsonArray(), the card of Salmon Run (Splatoon 2) that the API returns
 */
final class SalmonStats2Test extends Unit
{
    public function testRecord(): void
    {
        $model = new SalmonStats2();
        $model->work_count = 1234;
        $model->total_golden_eggs = 23456;
        $model->total_eggs = 345678;
        $model->total_rescued = 4567;
        $model->total_point = 567890;
        $model->as_of = '2020-01-02T03:04:05+00:00';
        $model->created_at = '2020-01-03T00:00:00+00:00';

        $this->assertSame(
            [
                'work_count' => 1234,
                'total_golden_eggs' => 23456,
                'total_eggs' => 345678,
                'total_rescued' => 4567,
                'total_point' => 567890,
                'as_of' => ['time' => 1577934245, 'iso8601' => '2020-01-02T03:04:05+00:00'],
                'registered_at' => ['time' => 1578009600, 'iso8601' => '2020-01-03T00:00:00+00:00'],
            ],
            Json::decode(Json::encode($model->toJsonArray())),
        );
    }

    public function testUnknownValuesAreNull(): void
    {
        $model = new SalmonStats2();
        $model->work_count = null;
        $model->total_golden_eggs = null;
        $model->total_eggs = null;
        $model->total_rescued = null;
        $model->total_point = null;
        $model->as_of = '';
        $model->created_at = 'not a time';

        $this->assertSame(
            [
                'work_count' => null,
                'total_golden_eggs' => null,
                'total_eggs' => null,
                'total_rescued' => null,
                'total_point' => null,
                'as_of' => null,
                'registered_at' => null,
            ],
            $model->toJsonArray(),
        );
    }

    public function testCountsAreIntegers(): void
    {
        // An attribute assigned by the code is not converted to the type of the column
        $model = new SalmonStats2();
        $model->work_count = '42';
        $model->total_golden_eggs = '';
        $model->as_of = '';
        $model->created_at = '';

        $json = $model->toJsonArray();

        $this->assertSame(42, $json['work_count']);
        $this->assertNull($json['total_golden_eggs']);
    }
}
