<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\bugfix;

use DateTimeImmutable;
use DateTimeInterface;
use Yii;
use app\components\helpers\TypeHelper;
use yii\base\Action;
use yii\db\Query;

use function array_map;
use function hash;
use function implode;
use function max;
use function min;

use const SORT_ASC;

final class Btl2SplatnetJsonAction extends Action
{
    /**
     * battle2_splatnet.json カラムが不正に文字列になっているのを修正
     *
     * Yii 2.0.14 で JSON/JSONB 型サポートが追加されたことに伴い、
     * battle2_splatnet テーブルの json カラムに格納されるデータが、
     * 二重に JSON エンコードされたデータとなった。
     * Json::encode(Json::encode($data)); という形。
     * 内側は stat.ink のプログラムが、「どうせ文字列型でやりとりする」
     * と自発的にエンコードしていたもの（2.0.13以前ではこうしないと動かなかった）
     * 外側は ActiveRecord か Connection あたりが 2.0.14 から変換するもの。
     * この変な JSON をほどいてやることで、まともな JSONB カラムに変換する。
     * レコード数によるが死ぬほど時間がかかる。
     */
    public function run(): int
    {
        $db = Yii::$app->db;
        $indexName = 'tmp_ix_battle2_splatnet_' . hash('crc32b', __METHOD__);
        echo "Creating index ...\n";
        $db->createCommand(
            'CREATE UNIQUE INDEX CONCURRENTLY IF NOT EXISTS ' .
            "[[{$indexName}]] ON {{battle2_splatnet}}([[id]]) " .
            "WHERE (JSONB_TYPEOF([[json]]) = 'string')",
        )
            ->execute();
        echo "Created\n";

        $countQuery = new Query()
            ->select(['count' => 'COUNT(*)'])
            ->from('battle2_splatnet')
            ->andWhere(['JSONB_TYPEOF([[json]])' => 'string']);
        while (true) {
            $count = (int)$countQuery->scalar();
            if ($count < 1) {
                break;
            }
            echo new DateTimeImmutable()->format(DateTimeInterface::ATOM) . " {$count} rows remains ... ";

            $db->transaction(static function ($db): void {
                $idList = array_map(
                    TypeHelper::int(...),
                    new Query()
                        ->select(['id'])
                        ->from('battle2_splatnet')
                        ->andWhere(['JSONB_TYPEOF([[json]])' => 'string'])
                        ->orderBy(['id' => SORT_ASC])
                        ->limit(2000)
                        ->column(),
                );
                if ($idList === []) {
                    return;
                }

                echo min($idList) . '-' . max($idList) . ' ';
                $db->createCommand(
                    'UPDATE {{battle2_splatnet}} ' .
                    'SET [[json]] = ([[json]]->>0)::JSONB ' .
                    "WHERE (JSONB_TYPEOF([[json]]) = 'string') " .
                    // quoteValue() keeps an integer as it is
                    'AND ([[id]] IN (' . implode(', ', $idList) . '))',
                )
                    ->execute();
                echo "commit ...\n";
            });
        }

        echo "Dropping index ...\n";
        $db->createCommand("DROP INDEX IF EXISTS {$indexName}")->execute();
        echo "Dropped\n";

        return 0;
    }
}
