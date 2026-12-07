<?php

declare(strict_types=1);

namespace tests\web;

use Codeception\Test\Unit;
use Override;
use app\components\web\MessagePackParser;
use yii\web\BadRequestHttpException;

use function chr;
use function extension_loaded;
use function msgpack_pack;

final class MessagePackParserTest extends Unit
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        if (!extension_loaded('msgpack')) {
            $this->markTestSkipped('The msgpack extension is not loaded');
        }
    }

    public function testMap(): void
    {
        $this->assertSame(
            ['agent' => 'test', 'kill' => 3],
            new MessagePackParser()->parse(
                msgpack_pack(['agent' => 'test', 'kill' => 3]),
                'application/x-msgpack',
            ),
        );
    }

    public function testScalarOrNilIsEmpty(): void
    {
        $parser = new MessagePackParser();
        $this->assertSame([], $parser->parse(msgpack_pack(42), 'application/x-msgpack'));
        $this->assertSame([], $parser->parse(msgpack_pack('text'), 'application/x-msgpack'));
        $this->assertSame([], $parser->parse(chr(0xc0), 'application/x-msgpack'));
        $this->assertSame([], $parser->parse(chr(0xc2), 'application/x-msgpack'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideBrokenBodies(): array
    {
        return [
            'never used' => [chr(0xc1)],
            'truncated map' => [chr(0x81)],
            'empty' => [''],
        ];
    }

    /**
     * @dataProvider provideBrokenBodies
     */
    public function testBrokenBody(string $body): void
    {
        $this->expectException(BadRequestHttpException::class);
        new MessagePackParser()->parse($body, 'application/x-msgpack');
    }
}
