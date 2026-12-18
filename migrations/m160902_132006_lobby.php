<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160902_132006_lobby extends Migration
{
    #[Override]
    public function safeUp()
    {
        foreach ($this->getData() as $key => $names) {
            $this->update('lobby', ['name' => $names[1]], ['key' => $key]);
        }

        return true;
    }

    #[Override]
    public function safeDown()
    {
        foreach ($this->getData() as $key => $names) {
            $this->update('lobby', ['name' => $names[0]], ['key' => $key]);
        }

        return true;
    }

    /**
     * @return array<string, array{string, string}>
     */
    private function getData(): array
    {
        return [
            'standard' => [
                'Standard Battle',
                'Solo Queue',
            ],
            'squad_2' => [
                'Squad Battle (2 Players)',
                'Squad Battle (Twin)',
            ],
            'squad_3' => [
                'Squad Battle (3 Players)',
                'Squad Battle (Tri)',
            ],
            'squad_4' => [
                'Squad Battle (4 Players)',
                'Squad Battle (Quad)',
            ],
        ];
    }
}
