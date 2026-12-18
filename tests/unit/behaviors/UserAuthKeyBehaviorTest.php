<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\behaviors;

use Codeception\Test\Unit;
use DateTimeImmutable;
use app\components\behaviors\UserAuthKeyBehavior;
use app\components\helpers\DateTimeHelper;
use app\models\UserAuthKey;

use function is_string;
use function password_verify;

final class UserAuthKeyBehaviorTest extends Unit
{
    public function testFillsTheKeyBeforeTheValidation(): void
    {
        $model = new UserAuthKey(['user_id' => 1]);
        $model->trigger(UserAuthKey::EVENT_BEFORE_VALIDATE);

        $raw = $model->auth_key_raw;
        $this->assertIsString($raw);
        $this->assertSame(UserAuthKeyBehavior::raw2hint($raw), $model->auth_key_hint);
        $this->assertTrue(password_verify($raw, $model->auth_key_hash));
        $this->assertTrue($model->validateHash($raw));
    }

    public function testFillsTheExpiryAfterTheValidPeriod(): void
    {
        $model = new UserAuthKey(['user_id' => 1]);
        $model->trigger(UserAuthKey::EVENT_BEFORE_VALIDATE);

        $expiresAt = $model->expires_at;
        $this->assertTrue(is_string($expiresAt));
        $this->assertSame(
            DateTimeHelper::now()->getTimestamp() + UserAuthKey::VALID_PERIOD,
            new DateTimeImmutable($expiresAt)->getTimestamp(),
        );
    }

    public function testIssuesAnotherKeyEachTime(): void
    {
        $first = new UserAuthKey(['user_id' => 1]);
        $first->trigger(UserAuthKey::EVENT_BEFORE_VALIDATE);
        $second = new UserAuthKey(['user_id' => 1]);
        $second->trigger(UserAuthKey::EVENT_BEFORE_VALIDATE);

        $this->assertNotSame($first->auth_key_raw, $second->auth_key_raw);
    }
}
