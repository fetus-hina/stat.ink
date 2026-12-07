<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170810_040928_ua_attr_groups extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('agent_group', ['name' => 'SquidTracks']);

        $ikaRec = $this->getGroupId('IkaRec');
        $squidTracks = $this->getGroupId('SquidTracks');

        $this->batchInsert('agent_group_map', ['group_id', 'agent_name'], [
            [$ikaRec, 'IkaRec2'],
            [$squidTracks, 'SquidTracks'],
            [$squidTracks, 'SplatTrack'],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('agent_group_map', [
            'agent_name' => [
                'IkaRec2',
                'SquidTracks',
                'SplatTrack',
            ],
        ]);
        $this->delete('agent_group', ['name' => 'SquidTracks']);

        return true;
    }

    private function getGroupId(string $name): int
    {
        return $this->key2id('agent_group', $name, 'name');
    }
}
