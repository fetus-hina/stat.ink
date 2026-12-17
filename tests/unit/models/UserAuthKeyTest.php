<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use app\models\UserAuthKey;

use function array_keys;

final class UserAuthKeyTest extends Unit
{
    public function testANewKeyPassesTheValidation(): void
    {
        $model = new UserAuthKey(['user_id' => 1]);

        // The behaviors fill the key before the validation, and the timestamps on insert after it.
        // user_id is left out, as its exist validator reads the database
        $this->assertTrue(
            $model->validate(['auth_key_hint', 'auth_key_hash', 'expires_at', 'created_at', 'updated_at']),
        );
        $this->assertNull($model->created_at);
    }

    public function testTheKeyIsRequired(): void
    {
        $model = new UserAuthKey(['user_id' => 1]);
        $model->detachBehaviors();

        $this->assertFalse($model->validate(['auth_key_hint', 'auth_key_hash', 'expires_at']));
        $this->assertSame(
            ['auth_key_hint', 'auth_key_hash', 'expires_at'],
            array_keys($model->getErrors()),
        );
    }
}
