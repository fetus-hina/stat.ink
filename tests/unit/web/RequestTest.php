<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\web;

use Codeception\Test\Unit;
use app\components\web\Request;
use stdClass;

final class RequestTest extends Unit
{
    public function testBodyParamsAsArray(): void
    {
        $request = new Request();
        $request->setBodyParams(['agent' => 'test', 'kill' => 3]);

        $this->assertSame(['agent' => 'test', 'kill' => 3], $request->getBodyParamsAsArray());
    }

    public function testBodyParamsAsArrayOfObject(): void
    {
        // A parser may give an object, which the forms cannot load
        $object = new stdClass();
        $object->agent = 'test';

        $request = new Request();
        $request->setBodyParams($object);

        $this->assertSame([], $request->getBodyParamsAsArray());
    }
}
