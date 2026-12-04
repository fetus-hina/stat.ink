<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\SplatoonVersion;
use yii\db\Migration;

final class m160804_131656_version_2_11 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('splatoon_version', ['tag', 'name', 'released_at'], [
            [ '2.11.0', '2.11.0', '2016-08-03T10:00:00+09:00' ],
        ]);
        $this->update(
            'battle',
            ['version_id' => SplatoonVersion::findOne(['tag' => '2.11.0'])->id],
            ['>=', 'end_at', '2016-08-03T10:00:00+09:00'],
        );
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'battle',
            ['version_id' => SplatoonVersion::findOne(['tag' => '2.10.0'])->id],
            ['version_id' => SplatoonVersion::findOne(['tag' => '2.11.0'])->id],
        );
        $this->delete('splatoon_version', ['tag' => '2.11.0']);
    }
}
