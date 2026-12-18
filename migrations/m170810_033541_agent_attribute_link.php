<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170810_033541_agent_attribute_link extends Migration
{
    #[Override]
    public function up()
    {
        $this->addColumn('agent_attribute', 'link_url', 'VARCHAR(256)');
        $this->update(
            'agent_attribute',
            ['link_url' => 'https://github.com/hasegaw/IkaLog/wiki/en_Home'],
            ['name' => ['IkaLog', 'TakoLog']],
        );
        $this->update(
            'agent_attribute',
            ['link_url' => 'https://play.google.com/store/apps/details?id=ink.pocketgopher.ikarec'],
            ['name' => ['IkaRec', 'IkaRecord']],
        );

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropColumn('agent_attribute', 'link_url');

        return true;
    }
}
