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

final class m160616_120644_jp15th_splatfest extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('splatfest', [
            'region_id' => TypeHelper::instanceOf(Region::findOne(['key' => 'jp']), Region::class)->id,
            'name' => 'きのこの山 vs たけのこの里',
            'start_at' => '2016-06-18 09:00:00+09',
            'end_at' => '2016-06-19 09:00:00+09',
            'order' => 15,
        ]);
        $festId = TypeHelper::instanceOf(
            Splatfest::find()
                ->joinWith('region', false)
                ->andWhere([
                    '{{region}}.[[key]]' => 'jp',
                    '{{splatfest}}.[[order]]' => 15,
                ])
                ->one(),
            Splatfest::class,
        )->id;

        $this->batchInsert('splatfest_team', ['fest_id', 'team_id', 'name'], [
            [ $festId, 1, 'きのこの山' ],
            [ $festId, 2, 'たけのこの里' ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $fest = Splatfest::find()
            ->joinWith('region', false)
            ->andWhere([
                '{{region}}.[[key]]' => 'jp',
                '{{splatfest}}.[[order]]' => 15,
            ])
            ->one();
        if ($fest === null) {
            return false;
        }
        $this->delete('splatfest_team', ['fest_id' => $fest->id]);
        $this->delete('splatfest', ['id' => $fest->id]);

        return true;
    }
}
