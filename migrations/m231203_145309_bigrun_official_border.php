<?php

/**
 * @copyright Copyright (C) 2015-2023 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;

final class m231203_145309_bigrun_official_border extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->createTable('{{%bigrun_official_border3}}', [
            'schedule_id' => $this->pkRef('{{%salmon_schedule3}}')->notNull(),
            'gold' => $this->integer()->notNull(),
            'silver' => $this->integer()->notNull(),
            'bronze' => $this->integer()->notNull(),

            'PRIMARY KEY ([[schedule_id]])',
        ]);

        $id = (new Query())
            ->select('id')
            ->from('{{%salmon_schedule3}}')
            ->andWhere(['start_at' => '2023-12-02T00:00:00+00:00'])
            ->andWhere(['not', ['big_map_id' => null]])
            ->limit(1)
            ->scalar();

        if (!TypeHelper::isBlank($id)) {
            $this->insert('{{%bigrun_official_border3}}', [
                'schedule_id' => $id,
                'gold' => 135,
                'silver' => 110,
                'bronze' => 85,
            ]);
        }

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->dropTable('{{%bigrun_official_border3}}');

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%bigrun_official_border3}}',
        ];
    }
}
