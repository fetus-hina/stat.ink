<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Region;
use app\models\Splatfest;
use app\models\SplatfestTeam;
use yii\db\Migration;

final class m160121_090220_jp10th_splatfest extends Migration
{
    #[Override]
    public function safeUp()
    {
        $model = new Splatfest();
        $model->attributes = [
            'region_id' => TypeHelper::instanceOf(Region::findOne(['key' => 'jp']), Region::class)->id,
            'name' => 'カンペキなカラダ vs カンペキな頭脳',
            'start_at' => '2016-01-23 12:00:00+09',
            'end_at' => '2016-01-24 12:00:00+09',
            'order' => 10,
        ];
        if (!$model->save()) {
            return false;
        }

        $team = new SplatfestTeam();
        $team->attributes = [
            'fest_id' => $model->id,
            'team_id' => 1,
            'name' => 'カンペキなカラダ',
        ];
        if (!$team->save()) {
            return false;
        }

        $team = new SplatfestTeam();
        $team->attributes = [
            'fest_id' => $model->id,
            'team_id' => 2,
            'name' => 'カンペキな頭脳',
        ];
        if (!$team->save()) {
            return false;
        }
    }

    #[Override]
    public function safeDown()
    {
        $fest = Splatfest::findOne([
            'region_id' => TypeHelper::instanceOf(Region::findOne(['key' => 'jp']), Region::class)->id,
            'order' => 10,
        ]);
        if (!$fest) {
            return false;
        }
        SplatfestTeam::deleteAll(['fest_id' => $fest->id]);
        if (!$fest->delete()) {
            return false;
        }
    }
}
