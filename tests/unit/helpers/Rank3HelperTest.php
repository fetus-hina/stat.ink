<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Yii;
use app\components\helpers\Rank3Helper;
use app\models\Rank3;

final class Rank3HelperTest extends Unit
{
    #[DataProvider('provideToNumber')]
    public function testToNumber(?int $expected, ?string $key, ?int $sPlus): void
    {
        $this->assertSame($expected, Rank3Helper::toNumber($key, $sPlus));
    }

    /**
     * @return array<string, array{int|null, string|null, int|null}>
     */
    public static function provideToNumber(): array
    {
        return [
            'C-' => [0, 'c-', null],
            'A+' => [8, 'a+', null],
            'S' => [9, 's', null],
            'S+ without the number' => [10, 's+', null],
            'S+0' => [10, 's+', 0],
            'S+50' => [60, 's+', 50],
            'the number is ignored below S+' => [9, 's', 5],
            'unknown key' => [null, 'x', null],
            'null' => [null, null, 3],
        ];
    }

    #[DataProvider('provideToLabel')]
    public function testToLabel(?string $expected, int $number): void
    {
        $this->assertSame($expected, Rank3Helper::toLabel($number));
    }

    /**
     * @return array<string, array{string|null, int}>
     */
    public static function provideToLabel(): array
    {
        return [
            'C-' => ['C-', 0],
            'S' => ['S', 9],
            'S+0' => ['S+0', 10],
            'S+50' => ['S+50', 60],
            'out of range' => [null, -1],
        ];
    }

    public function testToNameOfARank(): void
    {
        $this->assertSame('A+', Rank3Helper::toName(self::rank('a+', 'A+'), 5));
    }

    public function testToNameOfSPlusWithTheNumber(): void
    {
        $this->assertSame('S+ 12', Rank3Helper::toName(self::rank('s+', 'S+'), 12));
    }

    public function testToNameOfSPlusWithoutTheNumber(): void
    {
        $this->assertSame('S+', Rank3Helper::toName(self::rank('s+', 'S+'), null));
    }

    public function testToNameTranslatesTheName(): void
    {
        // The rank names are the same in every language, so use another message of the category
        $rank = self::rank('s', 'S zone');
        $savedLanguage = Yii::$app->language;
        try {
            Yii::$app->language = 'en-US';
            $this->assertSame('S zone', Rank3Helper::toName($rank, null));

            Yii::$app->language = 'ja-JP';
            $this->assertSame('S帯', Rank3Helper::toName($rank, null));
        } finally {
            Yii::$app->language = $savedLanguage;
        }
    }

    public function testToNameWithoutARank(): void
    {
        $this->assertNull(Rank3Helper::toName(null, 3));
    }

    private static function rank(string $key, string $name): Rank3
    {
        $rank = new Rank3();
        $rank->key = $key;
        $rank->name = $name;
        return $rank;
    }
}
