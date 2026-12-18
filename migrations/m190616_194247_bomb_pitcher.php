<?php

/**
 * @copyright Copyright (C) 2015-2019 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;
use yii\helpers\ArrayHelper;

final class m190616_194247_bomb_pitcher extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->alterColumn(
            'special2',
            'key',
            $this->string(32)->notNull(),
        );

        $newData = $this->getNewData();
        $this->batchInsert('special2', ['key', 'name'], array_map(
            static fn (string $key, array $values): array => [$key, $values['name']],
            array_keys($newData),
            array_values($newData),
        ));

        $ids = $this->getSpecialIDs();
        foreach ($newData as $key => $data) {
            if (!$this->checkCurrentSpecial($data['weapons'], $ids['pitcher'])) {
                return false;
            }

            $this->update(
                'weapon2',
                ['special_id' => $ids[$key]],
                ['key' => $data['weapons']],
            );
        }

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $ids = $this->getSpecialIDs();
        $this->update(
            'weapon2',
            ['special_id' => $ids['pitcher']],
            ['special_id' => array_values($ids)],
        );

        $this->delete('special2', [
            'key' => array_keys($this->getNewData()),
        ]);

        $this->alterColumn(
            'special2',
            'key',
            $this->string(16)->notNull(),
        );

        return true;
    }

    /**
     * @return array<string, array{name: string, weapons: list<string>}>
     */
    public function getNewData(): array
    {
        return [
            'curlingbomb_pitcher' => [
                'name' => 'Curling-Bomb Launcher',
                'weapons' => [
                    'campingshelter_sorella',
                    'promodeler_mg',
                ],
            ],
            'kyubanbomb_pitcher' => [
                'name' => 'Suction-Bomb Launcher',
                'weapons' => [
                    'furo_deco',
                    'nova_neo',
                    'sharp_neo',
                    'splatcharger_collabo',
                    'splatscope_collabo',
                    'sputtery',
                ],
            ],
            'quickbomb_pitcher' => [
                'name' => 'Burst-Bomb Launcher',
                'weapons' => [
                    'bamboo14mk2',
                    'bucketslosher_soda',
                ],
            ],
            'robotbomb_pitcher' => [
                'name' => 'Autobomb Launcher',
                'weapons' => [
                    'carbon_deco',
                    'quadhopper_white',
                ],
            ],
            'splashbomb_pitcher' => [
                'name' => 'Splat-Bomb Launcher',
                'weapons' => [
                    'parashelter_sorella',
                    'rapid',
                    'screwslosher_neo',
                    'variableroller',
                ],
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    public function getSpecialIDs(): array
    {
        // safeDown の実装でこの値の一覧に該当するものを全て pitcher に戻すので
        // 関係のないスペシャルをここの値に含めてはいけない

        $keys = array_merge(array_keys($this->getNewData()), ['pitcher']);
        return ArrayHelper::map(
            (new Query())->select('*')->from('special2')->andWhere(['key' => $keys])->all($this->db),
            static fn (array $row): string => TypeHelper::string($row['key']),
            static fn (array $row): int => TypeHelper::int($row['id']),
        );
    }

    /**
     * @param list<string> $weaponKeys
     */
    protected function checkCurrentSpecial(array $weaponKeys, int $requiredId): bool
    {
        $current = ArrayHelper::map(
            (new Query())->select('*')->from('weapon2')->andWhere(['key' => $weaponKeys])->all($this->db),
            static fn (array $row): string => TypeHelper::string($row['key']),
            static fn (array $row): ?int => TypeHelper::intOrNull($row['special_id']),
        );
        $results = true;
        foreach ($weaponKeys as $key) {
            if (!array_key_exists($key, $current)) {
                vfprintf(STDERR, "%s: weapon does not exists: %s\n", [
                    __METHOD__,
                    $key,
                ]);
                $results = false;
            } elseif ($current[$key] !== $requiredId) {
                vfprintf(STDERR, "%s: required special = %d, current special = %s\n", [
                    __METHOD__,
                    $requiredId,
                    $current[$key] ?? 'NULL',
                ]);
                $results = false;
            }
        }
        return $results;
    }
}
