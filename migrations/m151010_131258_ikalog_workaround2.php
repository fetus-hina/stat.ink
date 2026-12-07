<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Lobby;
use yii\db\Migration;

final class m151010_131258_ikalog_workaround2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $lobbyStandard = TypeHelper::instanceOf(Lobby::findOne(['key' => 'standard']), Lobby::class)->id;
        $lobbyFest = TypeHelper::instanceOf(Lobby::findOne(['key' => 'fest']), Lobby::class)->id;

        $this->update(
            'battle',
            ['lobby_id' => $lobbyFest],
            implode(' AND ', [
                "lobby_id = {$lobbyStandard}",
                'gender_id IS NOT NULL',
                'fest_title_id IS NOT NULL',
            ]),
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        return true;
    }
}
