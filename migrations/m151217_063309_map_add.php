<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Map;
use yii\db\Migration;

final class m151217_063309_map_add extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('map', ['key', 'name'], [
            ['shottsuru', 'Piranha Pit'],
            ['anchovy', 'Ancho-V Games'],
        ]);

        $this->batchInsert(
            'splapi_map',
            ['map_id', 'name'],
            [
                [ Map::findOne(['key' => 'shottsuru'])->id, 'ショッツル鉱山' ],
                [ Map::findOne(['key' => 'anchovy'])->id, 'アンチョビットゲームズ' ],
            ],
        );
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('splapi_map', [
            'map_id' => array_map(
                static fn ($a) => $a->id,
                Map::findAll(['key' => ['shottsuru', 'anchovy']]),
            ),
        ]);
        $this->delete('map', ['key' => ['shottsuru', 'anchovy']]);
    }
}
