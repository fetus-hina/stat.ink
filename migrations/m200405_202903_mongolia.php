<?php

/**
 * @copyright Copyright (C) 2015-2020 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use yii\db\Query;

final class m200405_202903_mongolia extends Migration
{
    #[Override]
    public function safeUp()
    {
        $region = $this->key2id('region', 'jp');

        $tzGroup = $this->key2id('timezone_group', 'East Asia', 'name');

        $order = (new Query())
            ->select('MAX([[order]])')
            ->from('timezone')
            ->where(['group_id' => $tzGroup])
            ->scalar();

        $this->batchInsert('timezone', ['identifier', 'name', 'order', 'region_id', 'group_id'], [
            [
                'Asia/Ulaanbaatar',
                'Mongolia',
                (int)$order + 1,
                (int)$region,
                (int)$tzGroup,
            ],
            [
                'Asia/Hovd',
                'Mongolia (West)',
                (int)$order + 2,
                (int)$region,
                (int)$tzGroup,
            ],
        ]);

        $this->insert('country', ['key' => 'mn', 'name' => 'Mongolia']);

        $country = $this->key2id('country', 'mn');

        $this->batchInsert('timezone_country', ['timezone_id', 'country_id'], array_map(
            static fn (array $row): array => [(int)$row['id'], (int)$country],
            (new Query())
                ->select('*')
                ->from('timezone')
                ->where(['identifier' => ['Asia/Ulaanbaatar', 'Asia/Hovd']])
                ->all(),
        ));
    }

    #[Override]
    public function safeDown()
    {
        $country = $this->key2id('country', 'mn');

        $this->delete('timezone_country', ['country_id' => (int)$country]);
        $this->delete('timezone', ['identifier' => ['Asia/Ulaanbaatar', 'Asia/Hovd']]);
        $this->delete('country', ['id' => (int)$country]);
    }
}
