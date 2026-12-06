<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use Override;
use Yii;
use app\actions\entire\knockout\KnockoutCount;
use app\actions\entire\knockout\MapKnockouts;
use app\models\Knockout;
use app\models\Rule;
use yii\web\ViewAction as BaseAction;

use function asort;
use function strnatcasecmp;
use function uasort;

final class KnockoutAction extends BaseAction
{
    #[Override]
    public function run(): string
    {
        $rules = [];
        $query = Rule::find()
            ->innerJoinWith('mode')
            ->andWhere(['{{game_mode}}.[[key]]' => 'gachi']);
        foreach ($query->all() as $rule) {
            $rules[$rule->key] = Yii::t('app-rule', $rule->name);
        }
        asort($rules);

        $names = [];
        $counts = [];
        foreach (Knockout::find()->with('map', 'rule')->each() as $row) {
            $map = $row->map->key;
            $names[$map] ??= new KeyName($map, Yii::t('app-map', $row->map->name));
            $counts[$map][$row->rule->key] = new KnockoutCount($row->battles, $row->knockouts);
        }

        $data = [];
        foreach ($names as $map => $name) {
            $data[$map] = new MapKnockouts($name, $counts[$map]);
        }

        uasort($data, static fn (MapKnockouts $a, MapKnockouts $b): int => strnatcasecmp($a->map->name, $b->map->name));

        return $this->controller->render('knockout', [
            'rules' => $rules,
            'data' => $data,
        ]);
    }
}
