<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Region;
use yii\db\Migration;

final class m160108_135055_tz extends Migration
{
    #[Override]
    public function safeUp()
    {
        $regionNA = TypeHelper::instanceOf(Region::findOne(['key' => 'na']), Region::class)->id;
        $this->batchInsert(
            'timezone',
            ['identifier', 'name', 'order', 'region_id'],
            [
                [ 'America/St_Johns', 'North America (Newfoundland)', 10001, $regionNA ],
                [ 'America/Halifax', 'North America (AT)', 10002, $regionNA ],
                [ 'America/Regina', 'North America (Saskatchewan)', 10003, $regionNA ],
            ],
        );

        $newOrder = [
            'America/St_Johns',
            'America/Halifax',
            'America/New_York',
            'America/Chicago',
            'America/Regina',
            'America/Denver',
            'America/Phoenix',
            'America/Los_Angeles',
            'America/Anchorage',
            'America/Adak',
            'Pacific/Honolulu',
        ];
        $order = 20 + count($newOrder);
        foreach (array_reverse($newOrder) as $ident) {
            $this->update('timezone', ['order' => $order--], ['identifier' => $ident]);
        }

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('timezone', [
            'identifier' => [
                'America/St_Johns',
                'America/Halifax',
                'America/Regina',
            ],
        ]);

        // order は戻さなくていいよね

        return true;
    }
}
