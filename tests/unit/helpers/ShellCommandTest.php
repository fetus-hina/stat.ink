<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use Yii;
use app\components\helpers\ShellCommand;
use app\components\helpers\ShellCommandResult;

use function getcwd;
use function realpath;
use function sys_get_temp_dir;

/**
 * Tests ShellCommand::run(), which runs a command line with exec()
 */
final class ShellCommandTest extends Unit
{
    public function testRunReturnsTheStatusAndTheOutputLines(): void
    {
        $result = ShellCommand::run("printf 'a\\nb\\n'");

        $this->assertSame(0, $result->status);
        $this->assertSame(['a', 'b'], $result->lines);
        $this->assertTrue($result->isSuccessful());
        $this->assertSame('b', $result->getLastLine());
    }

    public function testRunReturnsTheStatusOfAFailure(): void
    {
        $result = ShellCommand::run("sh -c 'exit 3'");

        $this->assertSame(3, $result->status);
        $this->assertSame([], $result->lines);
        $this->assertFalse($result->isSuccessful());
        $this->assertNull($result->getLastLine());
    }

    public function testRunRunsInTheApplicationDirectoryByDefault(): void
    {
        $result = ShellCommand::run('pwd -P');

        $this->assertSame([(string)realpath((string)Yii::getAlias('@app'))], $result->lines);
    }

    public function testRunRunsInTheWorkingDirectoryAndRestoresTheCurrentOne(): void
    {
        $cwd = getcwd();
        $dir = (string)realpath(sys_get_temp_dir());

        $result = ShellCommand::run('pwd -P', $dir);

        $this->assertSame([$dir], $result->lines);
        $this->assertSame($cwd, getcwd());
    }

    public function testRunDoesNotRunInAWorkingDirectoryThatCannotBeEntered(): void
    {
        $cwd = getcwd();

        $result = ShellCommand::run('true', '/nonexistent/dir');

        $this->assertSame(ShellCommandResult::STATUS_NOT_RUN, $result->status);
        $this->assertFalse($result->isSuccessful());
        $this->assertSame($cwd, getcwd());
    }
}
