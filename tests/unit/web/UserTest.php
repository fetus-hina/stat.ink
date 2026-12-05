<?php

declare(strict_types=1);

namespace tests\web;

use Closure;
use Codeception\Test\Unit;
use Override;
use TypeError;
use Yii;
use app\components\web\User;
use app\models\User as UserModel;
use yii\base\Component;
use yii\log\Logger;
use yii\web\IdentityInterface;
use yii\web\Request;
use yii\web\Response;
use yii\web\Session;

use function array_filter;
use function var_export;

final class UserTest extends Unit
{
    private ?Component $originalResponse = null;

    private ?Component $originalRequest = null;

    #[Override]
    protected function _before(): void
    {
        $this->originalResponse = Yii::$app->get('response');
        $this->originalRequest = Yii::$app->get('request');
        Yii::$app->set('response', new Response());
        Yii::$app->set('request', new Request(['cookieValidationKey' => 'test']));
    }

    #[Override]
    protected function _after(): void
    {
        Yii::$app->set('response', $this->originalResponse);
        Yii::$app->set('request', $this->originalRequest);
        Yii::$app->clear('session');
    }

    public function testRenewAuthStatusAcceptsValidSessionAuthKey(): void
    {
        $identity = $this->createUserModelIdentity('session-key');
        $user = $this->createUser($identity::class);
        $this->setSession(['__id' => 42, '__authKey' => 'session-key']);

        $this->renewAuthStatus($user);

        $this->assertSame($identity, $user->getIdentity(false));
    }

    public function testRenewAuthStatusDoesNotLogInvalidSessionAuthKey(): void
    {
        $identity = $this->createUserModelIdentity('valid-key');
        $user = $this->createUser($identity::class);
        $this->setSession(['__id' => 42, '__authKey' => 'leaked-key']);

        $originalLogger = Yii::getLogger();
        $logger = new Logger();
        Yii::setLogger($logger);
        try {
            $this->renewAuthStatus($user);
        } finally {
            Yii::setLogger($originalLogger);
        }

        $this->assertNull($user->getIdentity(false));
        $warnings = array_filter(
            $logger->messages,
            static fn (array $message): bool => $message[1] === Logger::LEVEL_WARNING,
        );
        $this->assertNotEmpty($warnings);
        foreach ($warnings as $message) {
            $this->assertStringNotContainsString('leaked-key', var_export($message[0], true));
        }
    }

    public function testSendsIdentityCookieWhenAuthKeyIsAvailable(): void
    {
        $user = $this->createUser();
        $this->sendIdentityCookie($user, $this->createIdentity(42, 'auth-key'));

        $cookie = Yii::$app->getResponse()->getCookies()->get('_identity_test');
        $this->assertNotNull($cookie);
        $this->assertIsString($cookie->value);
        $this->assertSame(
            ['id' => 42, 'authKey' => 'auth-key', 'duration' => 3600],
            $this->decodeIdentityCookieValue($user, $cookie->value),
        );
    }

    public function testDoesNotSendIdentityCookieWhenAuthKeyIsNull(): void
    {
        $this->sendIdentityCookie($this->createUser(), $this->createIdentity(42, null));

        $this->assertNull(Yii::$app->getResponse()->getCookies()->get('_identity_test'));
    }

    public function testRejectsIdentityWithoutId(): void
    {
        // IdentityInterface::getId() must return int|string; a broken cookie must not be issued silently
        $this->expectException(TypeError::class);
        $this->sendIdentityCookie($this->createUser(), $this->createIdentity(null, 'auth-key'));
    }

    /**
     * @param class-string<IdentityInterface> $identityClass
     */
    private function createUser(string $identityClass = UserModel::class): User
    {
        return new User([
            'enableAutoLogin' => $identityClass === UserModel::class,
            'enableSession' => false,
            'identityClass' => $identityClass,
            'identityCookie' => ['name' => '_identity_test'],
            'identityFixedKey' => 'test-secret',
        ]);
    }

    private function createIdentity(?int $id, ?string $authKey): IdentityInterface
    {
        return new class ($id, $authKey) implements IdentityInterface {
            public function __construct(
                private readonly ?int $id,
                private readonly ?string $authKey,
            ) {
            }

            #[Override]
            public static function findIdentity($id): null
            {
                return null;
            }

            #[Override]
            public static function findIdentityByAccessToken($token, $type = null): null
            {
                return null;
            }

            #[Override]
            public function getId(): ?int
            {
                return $this->id;
            }

            #[Override]
            public function getAuthKey(): ?string
            {
                return $this->authKey;
            }

            #[Override]
            public function validateAuthKey($authKey): bool
            {
                return $authKey === $this->authKey;
            }
        };
    }

    private function createUserModelIdentity(string $validAuthKey): UserModel
    {
        $identity = new class extends UserModel {
            public static ?self $instance = null;

            public string $validAuthKey = '';

            #[Override]
            public static function findIdentity($id): ?static
            {
                return self::$instance;
            }

            #[Override]
            public function validateAuthKey($authKey): bool
            {
                return $authKey === $this->validAuthKey;
            }
        };
        $identity->validAuthKey = $validAuthKey;
        $identity::$instance = $identity;

        return $identity;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function setSession(array $data): void
    {
        Yii::$app->set('session', new class (['data' => $data]) extends Session {
            /** @var array<string, mixed> */
            public array $data = [];

            #[Override]
            public function open(): void
            {
            }

            #[Override]
            public function getIsActive(): bool
            {
                return true;
            }

            #[Override]
            public function getHasSessionId(): bool
            {
                return true;
            }

            #[Override]
            public function regenerateID($deleteOldSession = false): void
            {
            }

            #[Override]
            public function get($key, $defaultValue = null): mixed
            {
                return $this->data[$key] ?? $defaultValue;
            }

            #[Override]
            public function set($key, $value): void
            {
                $this->data[$key] = $value;
            }

            #[Override]
            public function remove($key): mixed
            {
                $value = $this->data[$key] ?? null;
                unset($this->data[$key]);
                return $value;
            }
        });
    }

    private function renewAuthStatus(User $user): void
    {
        Closure::bind(
            function (): void {
                $this->renewAuthStatus();
            },
            $user,
            User::class,
        )();
    }

    private function sendIdentityCookie(User $user, IdentityInterface $identity): void
    {
        Closure::bind(
            function () use ($identity): void {
                $this->sendIdentityCookie($identity, 3600);
            },
            $user,
            User::class,
        )();
    }

    /**
     * @return array{id: int|string, authKey: string, duration: int}|null
     */
    private function decodeIdentityCookieValue(User $user, string $value): ?array
    {
        return Closure::bind(
            fn (): ?array => $this->decodeIdentityCookieValue($value),
            $user,
            User::class,
        )();
    }
}
