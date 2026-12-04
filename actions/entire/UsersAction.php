<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use Yii;
use app\actions\entire\users\Salmon3;
use app\actions\entire\users\Splatoon1;
use app\actions\entire\users\Splatoon2;
use app\actions\entire\users\Splatoon3;
use app\components\helpers\TypeHelper;
use app\models\Agent;
use app\models\AgentGroup;
use app\models\StatAgentUser;
use yii\base\Action;
use yii\db\Query;
use yii\web\Controller;

use function array_map;
use function assert;
use function strnatcasecmp;
use function usort;

/**
 * @phpstan-type PostStats array{date: string, battle: int, user: int}
 * @phpstan-type AgentVersionStats array{version: string, battles: int, users: int}
 * @phpstan-type AgentStats array{name: string, battles: int, users: int, versions: list<AgentVersionStats>}
 */
final class UsersAction extends Action
{
    use Salmon3;
    use Splatoon1;
    use Splatoon2;
    use Splatoon3;

    public function run(): string
    {
        Yii::$app->db
            ->createCommand("SET timezone TO 'UTC-6'")
            ->execute();

        $c = $this->controller;
        assert($c instanceof Controller);

        return $c->render('users', [
            'agentNames' => $this->getAgentNames(),
            'agents' => $this->getAgentStats(),
            'agents2' => $this->getAgentStats2(),
            'agents3' => $this->getAgentStats3(),
            'combineds' => $this->getCombineds(),
            'posts' => $this->getPostStats(),
            'posts2' => $this->getPostStats2(),
            'posts3' => $this->getPostStats3(),
            'postsSalmon3' => $this->getPostStatsSalmon3(),
        ]);
    }

    /**
     * @param int[] $idList
     * @return array<int, Agent>
     */
    private function queryAgentDetails(array $idList): array
    {
        $ret = [];
        foreach (Agent::findAll(['id' => $idList]) as $agent) {
            $ret[$agent->id] = $agent;
        }
        return $ret;
    }

    /**
     * @return string[]
     */
    protected function getAgentNames(): array
    {
        $query = new Query()
            ->select(['agent'])
            ->from(StatAgentUser::tableName())
            ->groupBy('agent');
        $list = [];
        foreach ($query->createCommand()->queryAll() as $row) {
            $list[] = TypeHelper::string(TypeHelper::array($row)['agent']);
        }
        usort($list, strnatcasecmp(...));
        return $list;
    }

    /**
     * @return string[]
     */
    protected function getCombineds(): array
    {
        $list = array_map(
            static fn (AgentGroup $a): string => $a->name,
            AgentGroup::find()->all(),
        );
        usort($list, strnatcasecmp(...));
        return $list;
    }
}
