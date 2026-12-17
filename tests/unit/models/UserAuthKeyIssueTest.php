<?php

declare(strict_types=1);

namespace tests\models;

use Closure;
use Codeception\Test\Unit;
use Yii;
use app\components\UserAuthKeyIssuer;
use app\models\User;
use app\models\UserAuthKey;
use yii\db\Connection;
use yii\db\Exception as DbException;

use function array_shift;

/**
 * Tests User::getAuthKey() with a stubbed UserAuthKeyIssuer::save()
 */
final class UserAuthKeyIssueTest extends Unit
{
    public static ?Connection $stubDb = null;

    private int $saveCount = 0;

    #[Override]
    protected function _after(): void
    {
        Yii::$container->clear(UserAuthKeyIssuer::class);
        self::$stubDb = null;
    }

    public function testReturnsTheSameKeyWithinTheInstance(): void
    {
        $this->stubSave(static fn (): bool => true);
        $user = $this->createUser();

        $first = $user->getAuthKey();
        $this->assertIsString($first);
        $this->assertSame($first, $user->getAuthKey());
        $this->assertSame(1, $this->saveCount);
    }

    public function testRetriesAfterFailure(): void
    {
        $results = [false, true];
        $this->stubSave(static function () use (&$results): bool {
            return (bool)array_shift($results);
        });
        $user = $this->createUser();

        $this->assertNull($user->getAuthKey());
        $this->assertIsString($user->getAuthKey());
        $this->assertSame(2, $this->saveCount);
    }

    public function testReturnsNullWhenDatabaseFails(): void
    {
        // Use a connection without a transaction; the test module wraps Yii::$app->db in one
        $this->stubSave(static fn (): bool => throw new DbException('connection lost'), new Connection());
        $user = $this->createUser();

        $this->assertNull($user->getAuthKey());
    }

    public function testRethrowsDatabaseErrorInsideTransaction(): void
    {
        $this->stubSave(static fn (): bool => throw new DbException('connection lost'), Yii::$app->db);
        $user = $this->createUser();

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $this->expectException(DbException::class);
            $user->getAuthKey();
        } finally {
            $transaction->rollBack();
        }
    }

    public function testIssuedKeyIsNotSerialized(): void
    {
        $this->stubSave(static fn (): bool => true);
        $user = $this->createUser();

        $key = $user->getAuthKey();
        $this->assertIsString($key);
        // Casting to an array exposes the private properties, which serialize() would store
        $this->assertNotContains($key, (array)$user);
    }

    /**
     * @param Closure(): bool $handler
     */
    private function stubSave(Closure $handler, ?Connection $db = null): void
    {
        self::$stubDb = $db;
        Yii::$container->set(
            UserAuthKeyIssuer::class,
            fn (): UserAuthKeyIssuer => new UserAuthKeyIssuer(
                save: function (UserAuthKey $model) use ($handler): bool {
                    ++$this->saveCount;
                    $model->auth_key_raw = 'raw-key-' . $this->saveCount;
                    return $handler();
                },
                getDb: static fn (): Connection => self::$stubDb ?? Yii::$app->db,
            ),
        );
    }

    private function createUser(): User
    {
        $user = new User();
        $user->id = 42;
        return $user;
    }
}
