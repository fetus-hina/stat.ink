<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

/**
 * @see https://github.com/fetus-hina/stat.ink/issues/2058
 */
final class m261206_063355_salmon_map3_english_short_names extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        foreach ($this->getData() as $key => [, $newName]) {
            $this->update('{{%salmon_map3}}', ['short_name' => $newName], ['key' => $key]);
        }

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        foreach ($this->getData() as $key => [$oldName]) {
            $this->update('{{%salmon_map3}}', ['short_name' => $oldName], ['key' => $key]);
        }

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%salmon_map3}}',
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    private function getData(): array
    {
        return [
            'aramaki' => ['Station', 'Sockeye'],
            'donpiko' => ['Arena', 'Bonerattle'],
        ];
    }
}
