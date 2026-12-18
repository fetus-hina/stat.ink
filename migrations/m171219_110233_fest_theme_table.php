<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Expression as DbExpr;
use yii\db\Query;
use yii\helpers\ArrayHelper;

final class m171219_110233_fest_theme_table extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('splatfest2_theme', [
            'id' => $this->primaryKey(),
            'name' => $this->string(32)->notNull()->unique(),
        ]);
        $this->batchInsert('splatfest2_theme', ['name'], $this->createData());

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('splatfest2_theme');

        return true;
    }

    /**
     * @return list<array{string}>
     */
    private function createData(): array
    {
        return array_map( // [ [name], [name], [name] ... ] ( for batchInsert )
            static fn (string $name): array => [$name],
            array_keys( // [ name, name, name ... ]
                $this->mergeData( // [ name => first_seen ]
                    $this->queryData('my_team_fes_theme'), // [ name => first_seen ]
                    $this->queryData('other_team_fes_theme'),
                ),
            ),
        );
    }

    /**
     * @return array<string, int>
     */
    private function queryData(string $field): array
    {
        $db = Yii::$app->db;
        $qField = new DbExpr(sprintf(
            '%s.%s->%s->>%s',
            $db->quoteTableName('battle2_splatnet'),
            $db->quoteColumnName('json'),
            $db->quoteValue($field),
            $db->quoteValue('name'),
        ));
        $query = (new Query())
            ->select([
                'first_seen' => 'MIN({{battle2}}.[[id]])',
                'name' => $qField,
            ])
            ->from('battle2')
            ->innerJoin('battle2_splatnet', '{{battle2}}.[[id]] = {{battle2_splatnet}}.[[id]]')
            ->innerJoin('mode2', '{{battle2}}.[[mode_id]] = {{mode2}}.[[id]]')
            ->innerJoin('lobby2', '{{battle2}}.[[lobby_id]] = {{lobby2}}.[[id]]')
            ->andWhere(['and',
                [
                    '{{mode2}}.[[key]]' => 'fest',
                    '{{lobby2}}.[[key]]' => 'standard',
                ],
                sprintf('%s IS NOT NULL', $qField),
            ])
            ->groupBy([$qField]);
        return ArrayHelper::map(
            $query->all(),
            static fn (array $row): string => TypeHelper::string($row['name']),
            static fn (array $row): int => TypeHelper::int($row['first_seen']),
        );
    }

    /**
     * @param array<string, int> ...$args
     * @return array<string, int>
     */
    private function mergeData(array ...$args): array
    {
        $result = [];
        foreach ($args as $arg) {
            foreach ($arg as $name => $firstSeen) {
                $result[$name] = (int)min(($result[$name] ?? PHP_INT_MAX), $firstSeen);
            }
        }
        asort($result);
        return $result;
    }
}
