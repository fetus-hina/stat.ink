<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160113_113141_en_gb extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('language', [
            'name' => 'English (NA)',
            'name_en' => 'English (NA)',
        ], [
            'lang' => 'en-US',
        ]);
        $this->insert('language', [
            'lang' => 'en-GB',
            'name' => 'English (EU/OC)',
            'name_en' => 'English (EU/OC)',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('language', ['lang' => 'en-GB']);
        $this->update('language', [
            'name' => 'English(US)',
            'name_en' => 'English(US)',
        ], [
            'lang' => 'en-US',
        ]);

        return true;
    }
}
