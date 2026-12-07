<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Splatfest;
use yii\db\Migration;
use yii\helpers\ArrayHelper;

final class m160618_002838_jp15th_splatfest_color extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'splatfest_team',
            ['color_hue' => 41],
            ['fest_id' => $this->getFestIdList(), 'team_id' => 1],
        );
        $this->update(
            'splatfest_team',
            ['color_hue' => 107],
            ['fest_id' => $this->getFestIdList(), 'team_id' => 2],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'splatfest_team',
            ['color_hue' => null],
            ['fest_id' => $this->getFestIdList()],
        );

        return true;
    }

    /**
     * @return array<int>
     */
    public function getFestIdList(): array
    {
        return ArrayHelper::getColumn(
            Splatfest::find()
                ->innerJoinWith('region', false)
                ->where([
                    '{{splatfest}}.[[order]]' => 15,
                    '{{region}}.[[key]]' => 'jp',
                ])
                ->asArray()
                ->all(),
            static fn (array $row): int => TypeHelper::int($row['id']),
        );
    }
}
