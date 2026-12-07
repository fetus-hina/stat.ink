<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\SplatoonVersion;
use yii\db\Migration;

final class m160916_103807_version_2_12 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('splatoon_version', ['tag', 'name', 'released_at'], [
            [ '2.12.0', '2.12.0', '2016-09-14T10:00:00+09:00' ],
        ]);
        $this->update(
            'battle',
            ['version_id' => TypeHelper::instanceOf(SplatoonVersion::findOne(['tag' => '2.12.0']), SplatoonVersion::class)->id],
            ['>=', 'end_at', '2016-09-14T10:00:00+09:00'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'battle',
            ['version_id' => TypeHelper::instanceOf(SplatoonVersion::findOne(['tag' => '2.11.0']), SplatoonVersion::class)->id],
            ['version_id' => TypeHelper::instanceOf(SplatoonVersion::findOne(['tag' => '2.12.0']), SplatoonVersion::class)->id],
        );
        $this->delete('splatoon_version', ['tag' => '2.12.0']);

        return true;
    }
}
