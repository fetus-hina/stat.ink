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

final class m160304_151540_jp12th_splatfest extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('splatfest', [
            'region_id' => TypeHelper::instanceOf(Region::findOne(['key' => 'jp']), Region::class)->id,
            'name' => 'ガンガンいこうぜ vs いのちだいじに',
            'start_at' => '2016-03-12 09:00:00+09',
            'end_at' => '2016-03-13 09:00:00+09',
            'order' => 12,
        ]);
        $festId = TypeHelper::instanceOf(
            Splatfest::find()
                ->joinWith(['region'])
                ->andWhere([
                    '{{region}}.[[key]]' => 'jp',
                    '{{splatfest}}.[[order]]' => 12,
                ])
                ->one(),
            Splatfest::class,
        )->id;

        $this->batchInsert('splatfest_team', ['fest_id', 'team_id', 'name', 'color_hue'], [
            [ $festId, 1, 'ガンガンいこうぜ', 332],
            [ $festId, 2, 'いのちだいじに', 34],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $fest = Splatfest::find()
            ->joinWith(['region'])
            ->andWhere([
                '{{region}}.[[key]]' => 'jp',
                '{{splatfest}}.[[order]]' => 12,
            ])
            ->one();
        if ($fest === null) {
            return false;
        }
        $this->delete('splatfest_team', ['fest_id' => $fest->id]);
        $this->delete('splatfest', ['fest_id' => $fest->id]);

        return true;
    }
}
