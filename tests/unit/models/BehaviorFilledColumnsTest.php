<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\models\OstatusPubsubhubbub;
use app\models\OstatusRsa;
use app\models\UserAuthKey;
use app\models\UserLoginHistory;
use app\models\UserPasskey;
use app\models\UserPasskeyUser;
use app\models\UserStat2;
use yii\db\ActiveRecord;

use function json_encode;

/**
 * Tests that the generated models do not require the columns that their behaviors fill on insert, after the
 * validation
 */
final class BehaviorFilledColumnsTest extends Unit
{
    /**
     * @return array<string, array{class-string<ActiveRecord>, list<string>}>
     */
    public static function modelProvider(): array
    {
        return [
            'OstatusPubsubhubbub' => [OstatusPubsubhubbub::class, ['created_at', 'updated_at']],
            'OstatusRsa' => [OstatusRsa::class, ['created_at', 'updated_at']],
            'UserAuthKey' => [UserAuthKey::class, ['created_at', 'updated_at']],
            'UserLoginHistory' => [
                UserLoginHistory::class,
                ['remote_addr', 'remote_port', 'created_at', 'updated_at'],
            ],
            'UserPasskey' => [UserPasskey::class, ['created_at', 'updated_at']],
            'UserPasskeyUser' => [UserPasskeyUser::class, ['created_at', 'updated_at']],
            'UserStat2' => [UserStat2::class, ['updated_at']],
        ];
    }

    /**
     * @param class-string<ActiveRecord> $class
     * @param list<string> $columns
     */
    #[DataProvider('modelProvider')]
    public function testTheFilledColumnsAreNotRequired(string $class, array $columns): void
    {
        $model = new $class();
        $model->detachBehaviors();

        $this->assertTrue($model->validate($columns), (string)json_encode($model->getErrors()));
    }
}
