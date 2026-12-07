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

final class m160423_105040_jp13th_splatfest extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('splatfest', [
            'region_id' => TypeHelper::instanceOf(Region::findOne(['key' => 'jp']), Region::class)->id,
            'name' => 'ガンガンいこうぜ vs いのちだいじに',
            'start_at' => '2016-04-23 09:00:00+09',
            'end_at' => '2016-04-24 09:00:00+09',
            'order' => 13,
        ]);
        $festId = TypeHelper::instanceOf(
            Splatfest::find()
                ->joinWith('region', false)
                ->andWhere([
                    '{{region}}.[[key]]' => 'jp',
                    '{{splatfest}}.[[order]]' => 13,
                ])
                ->one(),
            Splatfest::class,
        )->id;

        $this->batchInsert('splatfest_team', ['fest_id', 'team_id', 'name', 'color_hue'], [
            [ $festId, 1, 'ツナマヨネーズ', 184 ],
            [ $festId, 2, '紅しゃけ', 352 ],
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
                '{{splatfest}}.[[order]]' => 13,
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
