<?php

declare(strict_types=1);

namespace tests\models;

use Closure;
use Codeception\Test\Unit;
use Override;
use Yii;
use app\models\User;
use app\models\UserAuthKey;
use yii\db\Connection;
use yii\db\Exception as DbException;

use function array_shift;

/**
 * Tests User::getAuthKey() with a stubbed UserAuthKey::save()
 */
final class UserAuthKeyIssueTest extends Unit
{
    public static ?Connection $stubDb = null;

    private int $saveCount = 0;

    #[Override]
    protected function _after(): void
    {
        Yii::$container->clear(UserAuthKey::class);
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
            UserAuthKey::class,
            function ($container, $params, $config) use ($handler): UserAuthKey {
                $config['saveHandler'] = function () use ($handler): bool {
                    ++$this->saveCount;
                    return $handler();
                };

                return new class ($config) extends UserAuthKey {
                    public static int $counter = 1;

                    public ?Closure $saveHandler = null;

                    #[Override]
                    public function save($runValidation = true, $attributeNames = null): bool
                    {
                        $this->auth_key_raw = 'raw-key-' . self::$counter++;
                        return ($this->saveHandler ?? static fn (): bool => false)();
                    }

                    #[Override]
                    public static function getDb(): Connection
                    {
                        return UserAuthKeyIssueTest::$stubDb ?? parent::getDb();
                    }

                    #[Override]
                    public function attributes(): array
                    {
                        // Do not load the table schema from the stubbed connection
                        return [
                            'id',
                            'user_id',
                            'auth_key_hint',
                            'auth_key_hash',
                            'expires_at',
                            'created_at',
                            'updated_at',
                        ];
                    }
                };
            },
        );
    }

    private function createUser(): User
    {
        $user = new User();
        $user->id = 42;
        return $user;
    }
}
