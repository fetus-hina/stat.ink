<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v3\s3s;

use Override;
use Yii;
use app\actions\api\v3\s3s\usage\UsageRow;
use app\actions\api\v3\traits\ApiInitializerTrait;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use yii\base\Action;
use yii\db\Expression;
use yii\db\Query;

use function array_values;
use function gmdate;
use function usort;
use function vsprintf;

final class UsageAction extends Action
{
    use ApiInitializerTrait;

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->apiInit();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function run(): array
    {
        $conn = Yii::$app->db;
        $conn->createCommand("SET TIMEZONE TO 'Etc/UTC'")->execute();

        $today = gmdate('Y-m-d', DateTimeHelper::requestTime());
        $query = new Query()
            ->select([
                'date' => '{{%battle3}}.[[created_at]]::date',
                'version' => 'MAX({{%agent}}.[[version]])',
                'battles' => 'COUNT(*)',
                'users' => 'COUNT(DISTINCT {{%battle3}}.[[user_id]])',
            ])
            ->from('{{%battle3}}')
            ->innerJoin('{{%agent}}', '{{%battle3}}.[[agent_id]] = {{%agent}}.[[id]]')
            ->andWhere([
                '{{%battle3}}.[[is_deleted]]' => false,
                '{{%agent}}.[[name]]' => 's3s',
            ])
            ->andWhere([
                '>=',
                '{{%battle3}}.[[created_at]]::date',
                new Expression(
                    vsprintf("%s::date - '30 days'::interval", [
                        $conn->quoteValue($today),
                    ]),
                ),
            ])
            ->groupBy([
                '{{%battle3}}.[[created_at]]::date',
                '{{%battle3}}.[[agent_id]]',
            ]);
        $list = [];
        foreach ($query->createCommand()->queryAll() as $row) {
            $list[] = UsageRow::fromRow(TypeHelper::array($row));
        }
        usort($list, UsageRow::compare(...));

        $results = [];
        foreach ($list as $row) {
            $results[$row->date] ??= [
                'date' => $row->date,
                'versions' => [],
            ];
            $results[$row->date]['versions'][$row->version] = [
                'users' => $row->users,
                'battles' => $row->battles,
            ];
        }
        return array_values($results);
    }
}
