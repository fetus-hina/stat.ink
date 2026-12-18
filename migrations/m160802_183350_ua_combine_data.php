<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\AgentGroup;
use yii\db\Migration;

final class m160802_183350_ua_combine_data extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('agent_group', ['name'], [
            ['IkaLog'],
            ['IkaRec'],
        ]);

        $ikalog = $this->findGroup('IkaLog');
        $ikarec = $this->findGroup('IkaRec');

        $this->batchInsert('agent_group_map', ['group_id', 'agent_name'], [
            [ $ikalog, 'IkaLog' ],
            [ $ikalog, 'TakoLog' ],
            [ $ikarec, 'IkaRec' ],
            [ $ikarec, 'IkaRecord' ],
            [ $ikarec, 'IkaRec-en' ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('agent_group_map');
        $this->delete('agent_group');

        return true;
    }

    private function findGroup(string $name): int
    {
        return (int)TypeHelper::instanceOf(AgentGroup::findOne(['name' => $name]), AgentGroup::class)->id;
    }
}
