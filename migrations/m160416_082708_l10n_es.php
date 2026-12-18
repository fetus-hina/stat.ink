<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160416_082708_l10n_es extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('language', ['lang', 'name', 'name_en'], [
            [ 'es-ES', 'Español (EU)', 'Spanish (EU)' ],
            [ 'es-MX', 'Español (LA)', 'Spanish (LA)' ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('language', ['lang' => ['es-ES', 'es-MX']]);

        return true;
    }
}
