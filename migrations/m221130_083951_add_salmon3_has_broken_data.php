<?php

/**
 * @copyright Copyright (C) 2015-2022 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m221130_083951_add_salmon3_has_broken_data extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->addColumns('{{%salmon3}}', [
            'has_broken_data' => $this->boolean()->notNull()->defaultValue(false),
        ]);

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->dropColumn('{{%salmon3}}', 'has_broken_data');

        return true;
    }

    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%salmon3}}',
        ];
    }
}
