<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Region;
use yii\db\Migration;

final class m151223_113054_splatfest_order extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->execute('ALTER TABLE {{splatfest}} ADD COLUMN [[order]] INTEGER');
        $transaction = Yii::$app->db->beginTransaction();
        $jp = TypeHelper::instanceOf(Region::findOne(['key' => 'jp']), Region::class)->id;
        $jpStarts = [
            '2015-06-13 18:00:00+09',
            '2015-07-03 15:00:00+09',
            '2015-07-25 15:00:00+09',
            '2015-08-22 12:00:00+09',
            '2015-09-12 12:00:00+09',
            '2015-10-10 09:00:00+09',
            '2015-10-31 09:00:00+09',
            '2015-11-21 12:00:00+09',
            '2015-12-26 09:00:00+09',
        ];
        foreach ($jpStarts as $i => $startAt) {
            $this->update(
                'splatfest',
                ['order' => $i + 1],
                ['region_id' => $jp, 'start_at' => $startAt],
            );
        }
        $transaction->commit();
        $this->execute('ALTER TABLE {{splatfest}} ALTER COLUMN [[order]] SET NOT NULL');
        $this->createIndex('ix_splatfest_1', 'splatfest', ['region_id', 'order'], true);

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{splatfest}} DROP COLUMN [[order]]');

        return true;
    }
}
