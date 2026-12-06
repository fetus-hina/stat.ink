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
final class m261206_063353_map3_english_short_names extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        foreach ($this->getData() as $key => [, $newName]) {
            $this->update('{{%map3}}', ['short_name' => $newName], ['key' => $key]);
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
            $this->update('{{%map3}}', ['short_name' => $oldName], ['key' => $key]);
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
            '{{%map3}}',
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    private function getData(): array
    {
        return [
            'amabi' => ['Academy', 'Inkblot'],
            'baigai' => ['ROM-en', 'Ramen'],
            'chozame' => ['Shipyard', 'Sturgeon'],
            'decaline' => ['Underpass', 'Urchin'],
            'gonzui' => ['Alley', 'Eeltail'],
            'hirame' => ['Heights', 'Flounder'],
            'kajiki' => ['Airport', 'Marlin'],
            'kombu' => ['Track', 'Humpback'],
            'kusaya' => ['Springs', 'Brinewater'],
            'mahimahi' => ['Resort', 'Mahi'],
            'masaba' => ['Bridge', 'Hammerhead'],
            'mategai' => ['Spillway', 'Undertow'],
            'namero' => ['Metalworks', 'Mincemeat'],
            'nampla' => ['Ruins', "Um'ami"],
            'negitoro' => ['Depot', 'Bluefin'],
            'ohyo' => ['Cargo', 'Shipshape'],
            'ryugu' => ['Hub', 'Lemuria'],
            'sumeshi' => ['World', 'Wahoo'],
            'takaashi' => ['Capital', 'Crableg'],
            'taraport' => ['B&D', 'Barnacle'],
            'yagara' => ['Market', 'Hagglefish'],
            'yunohana' => ['Gorge', 'Scorch'],
            'zatou' => ['Mart', 'Mako'],
        ];
    }
}
