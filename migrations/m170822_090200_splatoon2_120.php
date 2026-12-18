<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170822_090200_splatoon2_120 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('splatoon_version2', ['tag', 'name', 'released_at'], [
            ['1.2.0', '1.2.0', '2017-08-23T11:00:00+09:00'],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'battle2',
            ['version_id' => $this->getId('1.1.2')],
            ['version_id' => $this->getId('1.2.0')],
        );
        $this->delete('splatoon_version2', ['tag' => '1.2.0']);

        return true;
    }

    private function getId(string $tag): int
    {
        return $this->key2id('splatoon_version2', $tag, 'tag');
    }
}
