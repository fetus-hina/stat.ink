<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Rule;
use app\models\TurfwarWinBonus;
use yii\db\Migration;

final class m160819_094109_nawabari_bonus_update extends Migration
{
    #[Override]
    public function safeUp()
    {
        $nawabari = TypeHelper::instanceOf(Rule::findOne(['key' => 'nawabari']), Rule::class)->id;

        $this->execute('LOCK TABLE {{battle}} IN EXCLUSIVE MODE');
        $this->execute(
            'ALTER TABLE {{battle}} ADD COLUMN [[bonus_id]] INTEGER NULL REFERENCES {{turfwar_win_bonus}}([[id]])',
        );
        $this->update(
            'battle',
            ['bonus_id' => $this->getBonusId('2015-05-28T00:00:01+09:00')],
            ['and',
                ['rule_id' => $nawabari],
                ['<', 'at', '2016-07-24T19:03:00+09:00'],
            ],
        );
        $this->update(
            'battle',
            ['bonus_id' => $this->getBonusId('2016-07-24T19:03:01+09:00')],
            ['and',
                ['rule_id' => $nawabari],
                ['>=', 'at', '2016-07-24T19:03:00+09:00'],
            ],
        );

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{battle}} DROP COLUMN [[bonus_id]]');

        return true;
    }

    private function getBonusId(string $at): int
    {
        return TypeHelper::instanceOf(
            TurfwarWinBonus::find()->at($at)->one(),
            TurfwarWinBonus::class,
        )->id;
    }
}
