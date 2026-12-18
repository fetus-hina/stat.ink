<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Region;
use app\models\Splatfest;
use yii\db\Migration;
use yii\db\Query;
use yii\helpers\ArrayHelper;

final class m160511_092026_14th_splatfest extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('splatfest', ['region_id', 'name', 'start_at', 'end_at', 'order'], [
            [
                'region_id' => TypeHelper::instanceOf(Region::findOne(['key' => 'jp']), Region::class)->id,
                'name' => 'オシャレなパーティー vs コスプレパーティー',
                'start_at' => '2016-05-14 12:00:00+09',
                'end_at' => '2016-05-15 19:00:00+09',
                'order' => 14,
            ],
            [
                'region_id' => TypeHelper::instanceOf(Region::findOne(['key' => 'eu']), Region::class)->id,
                'name' => 'Black Tie Event vs Fancy Dress Party',
                'start_at' => '2016-05-14 12:00:00+09',
                'end_at' => '2016-05-15 19:00:00+09',
                'order' => 14,
            ],
            [
                'region_id' => TypeHelper::instanceOf(Region::findOne(['key' => 'na']), Region::class)->id,
                'name' => 'Fancy Party vs Costume Party',
                'start_at' => '2016-05-14 12:00:00+09',
                'end_at' => '2016-05-15 19:00:00+09',
                'order' => 14,
            ],
        ]);
        $ids = ArrayHelper::map(
            (new Query())
                ->select([
                    'id' => '{{splatfest}}.[[id]]',
                    'region' => '{{region}}.[[key]]',
                ])
                ->from('splatfest')
                ->innerJoin('region', '{{splatfest}}.[[region_id]] = {{region}}.[[id]]')
                ->where(['{{splatfest}}.[[order]]' => 14])
                ->all(),
            'region',
            'id',
        );
        $this->batchInsert(
            'splatfest_team',
            ['fest_id', 'team_id', 'name'],
            [
                [ $ids['jp'], 1, 'オシャレなパーティー' ],
                [ $ids['jp'], 2, 'コスプレパーティー' ],
                [ $ids['eu'], 1, 'Black Tie Event' ],
                [ $ids['eu'], 2, 'Fancy Dress Party' ],
                [ $ids['na'], 1, 'Fancy Party ' ],
                [ $ids['na'], 2, 'Costume Party' ],
            ],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $ids = ArrayHelper::getColumn(
            Splatfest::find()->asArray()->where(['order' => 14])->all(),
            'id',
        );
        $this->delete('splatfest_team', ['fest_id' => $ids]);
        $this->delete('splatfest', ['id' => $ids]);

        return true;
    }
}
