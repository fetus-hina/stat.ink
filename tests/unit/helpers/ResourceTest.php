<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use Error;
use LogicException;
use app\components\helpers\Resource;

use function file_exists;
use function file_put_contents;
use function serialize;
use function sys_get_temp_dir;
use function tempnam;
use function unserialize;

final class ResourceTest extends Unit
{
    public function testGetReturnsTheValue(): void
    {
        $resource = new Resource('value', static fn (string $v): null => null);
        $this->assertSame('value', $resource->get());
    }

    public function testFreeIsCalledWithTheValueAsSoonAsTheObjectIsReleased(): void
    {
        $log = [];
        $resource = new Resource('value', static function (string $v) use (&$log): void {
            $log[] = $v;
        });
        $this->assertSame([], $log);

        unset($resource);
        $this->assertSame(['value'], $log);
    }

    public function testFreeMayTakeNoArguments(): void
    {
        $called = false;
        $resource = new Resource(true, static function () use (&$called): void {
            $called = true;
        });
        unset($resource);

        $this->assertTrue($called);
    }

    public function testFreeMayBeACallableString(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'statink-test-');
        $this->assertIsString($path);
        file_put_contents($path, 'x');

        $resource = new Resource($path, 'unlink');
        unset($resource);

        $this->assertFalse(file_exists($path));
    }

    public function testFreeIsNotCalledForAFalsyValue(): void
    {
        $called = false;
        $resource = new Resource('', static function () use (&$called): void {
            $called = true;
        });
        unset($resource);

        $this->assertFalse($called);
    }

    public function testCannotBeCloned(): void
    {
        $resource = new Resource('value', static fn (): null => null);

        $this->expectException(Error::class);
        $this->expectExceptionMessage('private');
        $this->assertNotSame($resource, clone $resource);
    }

    public function testCannotBeSerialized(): void
    {
        $resource = new Resource('value', static fn (): null => null);

        $this->expectException(LogicException::class);
        serialize($resource);
    }

    public function testCannotBeUnserialized(): void
    {
        $this->expectException(LogicException::class);
        unserialize('O:31:"app\\components\\helpers\\Resource":0:{}');
    }
}
