<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;
use yii\helpers\ArrayHelper;

final class m170507_103656_death_reason_data extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert(
            'death_reason_type2',
            ['key', 'name'],
            [
                ['main', 'Main Weapon'],
                ['sub', 'Sub Weapon'],
                ['special', 'Special Weapon'],
                ['oob', 'Out of Bounds'],
                ['gadget', 'Gadgets'],
            ],
        );

        $types = $this->getReasonTypes();

        $this->insert('death_reason2', [
            'key' => 'unknown',
            'name' => 'Unknown',
        ]);
        $this->batchInsert(
            'death_reason2',
            ['type_id', 'key', 'name'],
            [
                [$types['oob'], 'fall', 'Fall'],
                [$types['oob'], 'drown', 'Drowning'],
                [$types['oob'], 'oob', 'Out of Bounds'],
            ],
        );
        $this->batchInsert(
            'death_reason2',
            ['type_id', 'weapon_id', 'key', 'name'],
            array_map(
                static fn (array $row): array => [
                    (int)$types['main'],
                    TypeHelper::int($row['id']),
                    $row['key'],
                    $row['name'],
                ],
                (new Query())
                    ->select(['id', 'key', 'name'])
                    ->from('weapon2')
                    ->orderBy('id')
                    ->all(),
            ),
        );
        // この時点のサブウェポンは全部殺せる
        $this->batchInsert(
            'death_reason2',
            ['type_id', 'subweapon_id', 'key', 'name'],
            array_map(
                static fn (array $row): array => [
                    (int)$types['sub'],
                    TypeHelper::int($row['id']),
                    $row['key'],
                    $row['name'],
                ],
                (new Query())
                    ->select(['id', 'key', 'name'])
                    ->from('subweapon2')
                    ->orderBy('id')
                    ->all(),
            ),
        );
        // この時点のスペシャルウェポンは全部殺せる
        $this->batchInsert(
            'death_reason2',
            ['type_id', 'special_id', 'key', 'name'],
            array_map(
                static fn (array $row): array => [
                    (int)$types['special'],
                    TypeHelper::int($row['id']),
                    $row['key'],
                    $row['name'],
                ],
                (new Query())
                    ->select(['id', 'key', 'name'])
                    ->from('special2')
                    ->orderBy('id')
                    ->all(),
            ),
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('death_reason2');
        $this->delete('death_reason_type2');

        return true;
    }

    /**
     * @return array<string, int>
     */
    public function getReasonTypes(): array
    {
        return ArrayHelper::map(
            (new Query())
                ->select(['id', 'key'])
                ->from('death_reason_type2')
                ->all(),
            static fn (array $row): string => TypeHelper::string($row['key']),
            static fn (array $row): int => TypeHelper::int($row['id']),
        );
    }
}
