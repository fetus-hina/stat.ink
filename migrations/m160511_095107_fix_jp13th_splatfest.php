<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Region;
use yii\db\Migration;

final class m160511_095107_fix_jp13th_splatfest extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'splatfest',
            ['name' => 'ツナマヨネーズ vs 紅しゃけ'],
            [
                'region_id' => Region::findOne(['key' => 'jp'])->id,
                'order' => 13,
            ],
        );
    }

    #[Override]
    public function safeDown()
    {
    }
}
