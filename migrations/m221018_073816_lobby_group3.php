<?php

/**
 * @copyright Copyright (C) 2015-2022 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;
use yii\helpers\ArrayHelper;

final class m221018_073816_lobby_group3 extends Migration
{
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%lobby3}}',
            '{{%lobby_group3}}',
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->upTable();
        $this->alterLobby();

        return true;
    }

    private function upTable(): void
    {
        $this->createTable('{{%lobby_group3}}', [
            'id' => $this->primaryKey(),
            'key' => $this->apiKey3()->notNull(),
            'name' => $this->string(32)->notNull(),
            'rank' => $this->integer()->notNull()->unique(),
            'importance' => $this->integer()->notNull()->unique(),
        ]);

        $this->batchInsert('{{%lobby_group3}}', ['key', 'name', 'rank', 'importance'], [
            ['regular', 'Regular Battle', 100, 400],
            ['bankara', 'Anarchy Battle', 200, 500],
            ['splatfest', 'Splatfest', 700, 300],
            ['private', 'Private Battle', 900, 100],
        ]);
    }

    private function alterLobby(): void
    {
        $idMap = ArrayHelper::map(
            (new Query())->select(['id', 'key'])->from('{{%lobby_group3}}')->all(),
            static fn (array $row): string => TypeHelper::string($row['key']),
            static fn (array $row): int => TypeHelper::int($row['id']),
        );

        $updateMap = [
            'bankara_challenge' => $idMap['bankara'],
            'bankara_open' => $idMap['bankara'],
            'private' => $idMap['private'],
            'regular' => $idMap['regular'],
            'splatfest_challenge' => $idMap['splatfest'],
            'splatfest_open' => $idMap['splatfest'],
        ];
        unset($idMap);

        $this->addColumn(
            '{{%lobby3}}',
            'group_id',
            (string)$this->pkRef('{{%lobby_group3}}')->null(),
        );

        $db = $this->db;

        $sql = vsprintf('UPDATE %s SET [[group_id]] = %s', [
            $db->quoteTableName('{{%lobby3}}'),
            vsprintf('(CASE %s %s END)', [
                $db->quoteColumnName('key'),
                implode(' ', array_map(
                    static fn (string $key, $id): string => vsprintf('WHEN %s THEN %d', [
                        $db->quoteValue($key),
                        (int)$id,
                    ]),
                    array_keys($updateMap),
                    array_values($updateMap),
                )),
            ]),
        ]);
        $this->execute($sql);

        $this->alterColumn(
            '{{%lobby3}}',
            'group_id',
            (string)$this->integer()->notNull(),
        );
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->dropColumn('{{%lobby3}}', 'group_id');
        $this->dropTable('{{%lobby_group3}}');

        return true;
    }
}
