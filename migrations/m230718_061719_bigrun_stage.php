<?php

/**
 * @copyright Copyright (C) 2015-2023 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m230718_061719_bigrun_stage extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->addColumn(
            '{{%map3}}',
            'bigrun',
            (string)$this->boolean()->notNull()->defaultValue(false),
        );

        $this->update(
            '{{%map3}}',
            ['bigrun' => true],
            [
                'key' => [
                    'sumeshi',
                    'amabi',
                    'mategai',
                ],
            ],
        );

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->dropColumn('{{%map3}}', 'bigrun');

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%map3}}',
        ];
    }
}
