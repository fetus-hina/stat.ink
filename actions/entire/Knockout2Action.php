<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\Knockout2;
use app\models\Knockout2FilterForm;
use yii\web\ViewAction as BaseAction;

final class Knockout2Action extends BaseAction
{
    #[Override]
    public function run(): string
    {
        $form = Yii::createObject(Knockout2FilterForm::class);

        $query = Knockout2::find()
            ->asArray()
            ->from('knockout2')
            ->innerJoinWith(['rule', 'map'], false)
            ->groupBy(['rule_id', 'map_id'])
            ->select([
                'rule' => 'MAX(rule2.key)',
                'map' => 'MAX(map2.key)',
                'battles' => 'SUM([[battles]])',
                'knockouts' => 'SUM([[knockouts]])',
                'avg_game_time' => 'SUM(avg_game_time * battles) / NULLIF(SUM(battles), 0)',
                'avg_knockout_time' => 'SUM(avg_knockout_time * knockouts) / NULLIF(SUM(knockouts), 0)',
            ]);

        if ($form->load($_GET) && $form->validate()) {
            if ($form->lobby != '') {
                $query
                    ->innerJoinWith('lobby', false)
                    ->andWhere([
                        '{{lobby2}}.[[key]]' => (static function (string $lobby): array|string {
                            switch ($lobby) {
                                case 'squad':
                                    return ['squad_2', 'squad_4'];

                                case 'standard':
                                case 'squad_2':
                                case 'squad_4':
                                    return $lobby;

                                default:
                                    return 'ERROR';
                            }
                        })(TypeHelper::string($form->lobby)),
                    ]);
            }
            if ($form->rank != '') {
                $query
                    ->innerJoinWith('rank.group', false)
                    ->andWhere(['{{rank_group2}}.[[key]]' => $form->rank]);
            }
        }

        // $data[map][rule]
        $data = [];
        foreach ($query->all() as $row) {
            $rule = TypeHelper::string($row['rule']);
            $map = TypeHelper::string($row['map']);
            $data[$map][$rule] = [
                'rule' => $rule,
                'map' => $map,
                'battles' => TypeHelper::int($row['battles']),
                'knockouts' => TypeHelper::int($row['knockouts']),
                'avg_game_time' => TypeHelper::numericOrNull($row['avg_game_time']),
                'avg_knockout_time' => TypeHelper::numericOrNull($row['avg_knockout_time']),
            ];
        }

        return $this->controller->render('knockout2.php', [
            'data' => $data,
            'form' => $form,
        ]);
    }
}
