<?php

declare(strict_types=1);

namespace tests\validators;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use RuntimeException;
use app\components\validators\BattleImageValidator;

use function imagecreatetruecolor;
use function imagepng;
use function ob_get_clean;
use function ob_start;

final class BattleImageValidatorTest extends Unit
{
    #[DataProvider('provideSizes')]
    public function testSize(bool $expected, int $width, int $height): void
    {
        $validator = new BattleImageValidator();

        $this->assertSame($expected, $validator->validate($this->png($width, $height)));
    }

    /**
     * @return array<string, array{bool, int, int}>
     */
    public static function provideSizes(): array
    {
        return [
            'smallest' => [true, 100, 100],
            'too narrow' => [false, 99, 100],
            'too low' => [false, 100, 99],
            'widest' => [true, 3840, 100],
            'too wide' => [false, 3841, 100],
            'highest' => [true, 100, 2160],
            'too high' => [false, 100, 2161],
        ];
    }

    public function testEmptyIsValid(): void
    {
        $validator = new BattleImageValidator();

        $this->assertTrue($validator->validate(null));
        $this->assertTrue($validator->validate(''));
    }

    public function testBrokenImageIsInvalid(): void
    {
        $validator = new BattleImageValidator();

        $this->assertFalse($validator->validate('not an image'));
    }

    private function png(int $width, int $height): string
    {
        $gd = imagecreatetruecolor($width, $height);
        if ($gd === false) {
            throw new RuntimeException('Could not create an image');
        }

        ob_start();
        imagepng($gd);
        $data = ob_get_clean();
        if ($data === false) {
            throw new RuntimeException('Could not encode the image');
        }

        return $data;
    }
}
