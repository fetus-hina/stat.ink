<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\SplatoonVersion;
use yii\db\Migration;

final class m160708_074713_fix_version_2_10 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'splatoon_version',
            ['released_at' => '2016-07-08T14:00:00+09:00'],
            ['tag' => '2.10.0'],
        );
        $this->update(
            'battle',
            ['version_id' => TypeHelper::instanceOf(SplatoonVersion::findOne(['tag' => '2.10.0']), SplatoonVersion::class)->id],
            ['>=', 'end_at', '2016-07-08T14:00:00+09:00'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'splatoon_version',
            ['released_at' => '2016-07-06T14:00:00+09:00'],
            ['tag' => '2.10.0'],
        );

        return true;
    }
}
