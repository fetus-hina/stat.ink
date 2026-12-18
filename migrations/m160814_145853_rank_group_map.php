<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\RankGroup;
use yii\db\Migration;

final class m160814_145853_rank_group_map extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $map = [
            'c' => ['c-', 'c', 'c+'],
            'b' => ['b-', 'b', 'b+'],
            'a' => ['a-', 'a', 'a+'],
            's' => ['s', 's+'],
        ];
        $this->execute('ALTER TABLE {{rank}} ADD COLUMN [[group_id]] INTEGER');
        foreach ($map as $groupKey => $rankKeys) {
            $this->update(
                'rank',
                ['group_id' => TypeHelper::instanceOf(RankGroup::findOne(['key' => $groupKey]), RankGroup::class)->id],
                ['key' => $rankKeys],
            );
        }
        $this->execute('ALTER TABLE {{rank}} ALTER COLUMN [[group_id]] SET NOT NULL');
        $this->addForeignKey('fk_rank_1', 'rank', 'group_id', 'rank_group', 'id');

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{rank}} DROP COLUMN [[group_id]]');

        return true;
    }
}
