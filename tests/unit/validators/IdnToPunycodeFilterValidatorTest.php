<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\validators;

use Codeception\Test\Unit;
use app\components\validators\IdnToPunycodeFilterValidator;
use yii\base\DynamicModel;

use function var_export;

final class IdnToPunycodeFilterValidatorTest extends Unit
{
    private function filter(mixed $value): mixed
    {
        $model = new DynamicModel(['value' => $value]);
        $model->addRule(['value'], IdnToPunycodeFilterValidator::class);
        $this->assertTrue($model->validate());
        return $model->value;
    }

    public function testConvertsTheHostOfUrl(): void
    {
        $this->assertSame('https://xn--r8jz45g.xn--zckzah/パス', $this->filter('https://例え.テスト/パス'));
        $this->assertSame('https://example.com:8080/A', $this->filter('https://EXAMPLE.com:8080/A'));
    }

    public function testConvertsTheHostWithoutScheme(): void
    {
        $this->assertSame('xn--eckwd4c7c.jp', $this->filter('ドメイン.jp'));
        $this->assertSame('xn--eckwd4c7c.jp/パス', $this->filter('ドメイン.jp/パス'));
    }

    public function testKeepsEmptyAndNonStringValues(): void
    {
        // The edit forms leave link_url empty when the user clears it
        foreach ([null, '', ['https://例え.テスト/'], 123] as $value) {
            $this->assertSame($value, $this->filter($value), var_export($value, true));
        }
    }
}
