<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170904_111014_version2_1_3_0 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('splatoon_version2', ['tag', 'name', 'released_at'], [
            ['1.3.0', '1.3.0', '2017-09-08T10:00:00+09:00'],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'battle2',
            ['version_id' => $this->getId('1.2.0')],
            ['version_id' => $this->getId('1.3.0')],
        );
        $this->delete('splatoon_version2', ['tag' => '1.3.0']);

        return true;
    }

    private function getId(string $tag): int
    {
        return $this->key2id('splatoon_version2', $tag, 'tag');
    }
}
