<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use yii\db\Query;

final class m170611_093418_e3_death_reasons2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->registerWeapons();
        $this->registerSubweapons();
        $this->registerSpecials();

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->unregisterSpecials();
        $this->unregisterSubweapons();
        $this->unregisterWeapons();

        return true;
    }

    private function registerWeapons(): void
    {
        $this->register(
            $this->key2id('death_reason_type2', 'main'),
            'weapon2',
            [
                'barrelspinner',
                'bucketslosher',
                'dynamo',
                'hokusai',
                'hotblaster',
                'prime',
                'sharp',
                'splatscope',
            ],
            'weapon_id',
        );
    }

    private function unregisterWeapons(): void
    {
        $this->unregister([
            'barrelspinner',
            'bucketslosher',
            'dynamo',
            'hokusai',
            'hotblaster',
            'prime',
            'sharp',
            'splatscope',
        ]);
    }

    private function registerSubweapons(): void
    {
        $this->register(
            $this->key2id('death_reason_type2', 'sub'),
            'subweapon2',
            [
                'rocketbomb',
                'splashshield',
                'sprinkler',
                'trap',
            ],
            'subweapon_id',
        );
    }

    private function unregisterSubweapons(): void
    {
        $this->unregister([
            'rocketbomb',
            'splashshield',
            'sprinkler',
            'trap',
        ]);
    }

    private function registerSpecials(): void
    {
        $this->register(
            $this->key2id('death_reason_type2', 'special'),
            'special2',
            ['amefurashi'],
            'special_id',
        );
    }

    private function unregisterSpecials(): void
    {
        $this->unregister(['amefurashi']);
    }

    /**
     * @param list<string> $keys
     */
    private function register(int $typeId, string $table, array $keys, string $idCol): void
    {
        $this->batchInsert(
            'death_reason2',
            [
                'key',
                'type_id',
                $idCol,
                'name',
            ],
            array_map(
                static fn (array $row): array => [
                    $row['key'],
                    $typeId,
                    $row['id'],
                    $row['name'],
                ],
                (new Query())
                    ->select(['key', 'id', 'name'])
                    ->from($table)
                    ->where(['key' => $keys])
                    ->orderBy('id ASC')
                    ->all(),
            ),
        );
    }

    /**
     * @param list<string> $key
     */
    private function unregister(array $key): void
    {
        $this->delete('death_reason2', ['key' => $key]);
    }
}
