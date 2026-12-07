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

final class m160514_053244_14th_splatfest_color extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'splatfest_team',
            ['color_hue' => 169],
            ['fest_id' => $this->getFestIdList(), 'team_id' => 1],
        );
        $this->update(
            'splatfest_team',
            ['color_hue' => 33],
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
                ->where(['{{splatfest}}.[[order]]' => 14])
                ->asArray()
                ->all(),
            static fn (array $row): int => TypeHelper::int($row['id']),
        );
    }
}
