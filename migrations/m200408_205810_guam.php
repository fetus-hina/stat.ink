<?php

/**
 * @copyright Copyright (C) 2015-2020 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;

final class m200408_205810_guam extends Migration
{
    #[Override]
    public function safeUp()
    {
        $micronesia = $this->key2id('timezone_group', 'Micronesia', 'name');

        $saipanOrder = TypeHelper::int(
            (new Query())
                ->select('[[order]]')
                ->from('timezone')
                ->where(['timezone.identifier' => 'Pacific/Saipan'])
                ->scalar(),
        );

        // 北マリアナ諸島を1つ後ろにずらす
        $this->update(
            'timezone',
            ['order' => $saipanOrder + 1],
            ['timezone.identifier' => 'Pacific/Saipan'],
        );

        // グアムの移籍
        $guam = $this->key2id('timezone', 'Pacific/Guam', 'identifier');

        $this->update(
            'timezone',
            [
                'group_id' => $micronesia,
                'order' => $saipanOrder,
            ],
            ['id' => $guam],
        );

        $this->insert('country', ['key' => 'gu', 'name' => 'Guam']);
        $this->delete('timezone_country', ['timezone_id' => $guam]);
        $this->insert('timezone_country', [
            'timezone_id' => $guam,
            'country_id' => $this->key2id('country', 'gu'),
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        // めんどくさいので down は未サポート
        return false;
    }
}
