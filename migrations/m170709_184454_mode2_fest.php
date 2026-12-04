<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use yii\db\Query;

final class m170709_184454_mode2_fest extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('mode2', [
            'key' => 'fest',
            'name' => 'Splatfest',
        ]);
        $this->insert('mode_rule2', [
            'mode_id' => (new Query())
                ->select('id')
                ->from('mode2')
                ->where(['key' => 'fest'])
                ->scalar(),
            'rule_id' => (new Query())
                ->select('id')
                ->from('rule2')
                ->where(['key' => 'nawabari'])
                ->scalar(),
        ]);
    }

    #[Override]
    public function safeDown()
    {
        $modeId = (new Query())
            ->select('id')
            ->from('mode2')
            ->where(['key' => 'fest'])
            ->scalar();
        $this->delete('mode_rule2', ['mode_id' => $modeId]);
        $this->delete('mode2', ['id' => $modeId]);
    }
}
