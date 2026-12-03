<?php

declare(strict_types=1);

namespace tests\models\api\v1;

use Codeception\Test\Unit;
use app\models\api\v1\InputValueHelper;
use stdClass;

final class InputValueHelperTest extends Unit
{
    public function testAttributesOfKeepsStringKeys(): void
    {
        $this->assertSame(
            ['a' => 1, 'b' => [2]],
            InputValueHelper::attributesOf(['a' => 1, 0 => 'x', 'b' => [2]]),
        );
    }

    public function testAttributesOfReturnsEmptyForNonArray(): void
    {
        $this->assertSame([], InputValueHelper::attributesOf(null));
        $this->assertSame([], InputValueHelper::attributesOf('x'));
        $this->assertSame([], InputValueHelper::attributesOf(new stdClass()));
    }

    public function testOptionalInt(): void
    {
        $this->assertSame(12, InputValueHelper::optionalInt('12'));
        $this->assertSame(12, InputValueHelper::optionalInt(12));
        $this->assertSame(120, InputValueHelper::optionalInt('0120'));
        $this->assertSame(0, InputValueHelper::optionalInt('0'));
        $this->assertNull(InputValueHelper::optionalInt(''));
        $this->assertNull(InputValueHelper::optionalInt(null));
        $this->assertNull(InputValueHelper::optionalInt([]));
    }

    public function testOptionalString(): void
    {
        $this->assertSame(' a ', InputValueHelper::optionalString(' a '));
        $this->assertSame('0', InputValueHelper::optionalString('0'));
        $this->assertSame('12', InputValueHelper::optionalString(12));
        $this->assertNull(InputValueHelper::optionalString(''));
        $this->assertNull(InputValueHelper::optionalString(null));
        $this->assertNull(InputValueHelper::optionalString(['x']));
    }

    public function testOptionalPercent(): void
    {
        $this->assertSame('45.7', InputValueHelper::optionalPercent('45.67'));
        $this->assertSame('54.3', InputValueHelper::optionalPercent(54.3));
        $this->assertSame('0.0', InputValueHelper::optionalPercent(0));
        $this->assertNull(InputValueHelper::optionalPercent(''));
        $this->assertNull(InputValueHelper::optionalPercent(null));
    }

    public function testTeamColorHue(): void
    {
        $this->assertSame(120, InputValueHelper::teamColorHue(['hue' => '120', 'rgb' => [0, 0, 0]]));
        $this->assertSame(0, InputValueHelper::teamColorHue(['hue' => 0, 'rgb' => [0, 0, 0]]));
        $this->assertNull(InputValueHelper::teamColorHue(['hue' => null, 'rgb' => [0, 0, 0]]));
        $this->assertNull(InputValueHelper::teamColorHue([]));
        $this->assertNull(InputValueHelper::teamColorHue(null));
    }

    public function testTeamColorRgb(): void
    {
        $this->assertSame('ff8000', InputValueHelper::teamColorRgb(['hue' => 30, 'rgb' => [255, '128', 0]]));
        $this->assertNull(InputValueHelper::teamColorRgb(['hue' => 30, 'rgb' => null]));
        $this->assertNull(InputValueHelper::teamColorRgb([]));
        $this->assertNull(InputValueHelper::teamColorRgb(null));
    }

    public function testColorComponent(): void
    {
        $this->assertSame(0, InputValueHelper::colorComponent(0));
        $this->assertSame(255, InputValueHelper::colorComponent('255'));
        $this->assertSame(12, InputValueHelper::colorComponent(' 12'));
        $this->assertSame(255, InputValueHelper::colorComponent(300));
        $this->assertSame(0, InputValueHelper::colorComponent(-1));
        $this->assertSame(0, InputValueHelper::colorComponent(null));
    }
}
