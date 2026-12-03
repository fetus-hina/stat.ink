<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

namespace app\actions\stage;

use Override;
use Yii;
use app\actions\stage\map\History;
use app\actions\stage\map\RuleData;
use app\components\helpers\TypeHelper;
use app\models\GameMode;
use app\models\Map;
use app\models\Rule;
use app\models\StageMapForm;
use app\models\StatWeaponMapTrend;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function array_map;
use function array_merge;
use function array_values;
use function strnatcasecmp;
use function uasort;
use function usort;

use const SORT_DESC;

final class MapAction extends BaseAction
{
    private const int HISTORY_COUNT = 5;

    public Map $map;

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->prepare();
    }

    private function prepare(): void
    {
        // {{{
        $req = Yii::$app->request;

        $model = StageMapForm::validateData(['map' => $req->get('map')]);

        if ($model->hasErrors()) {
            self::http404();
        }

        $map = Map::findOne(['key' => $model->map]);
        if (!$map) {
            self::http404();
        }
        $this->map = $map;
        // }}}
    }

    #[Override]
    public function run(): string
    {
        $maps = [];
        foreach (Map::find()->all() as $_) {
            $maps[$_->key] = Yii::t('app-map', $_->name);
        }
        uasort($maps, strnatcasecmp(...));

        return $this->controller->render('map', [
            'map' => $this->map,
            'data' => $this->buildData(),
            'maps' => $maps,
        ]);
    }

    /**
     * @return list<RuleData>
     */
    private function buildData(): array
    {
        // {{{
        $rules = [];
        foreach (GameMode::find()->orderBy('id ASC')->all() as $mode) {
            $tmp = array_map(
                function (Rule $rule): RuleData {
                    $periods = $this->map->getPeriodMaps()
                        ->select(['period'])
                        ->andWhere(['rule_id' => $rule->id])
                        ->orderBy(['period' => SORT_DESC])
                        ->limit(self::HISTORY_COUNT + 1)
                        ->column();
                    $total = StatWeaponMapTrend::find()
                        ->where([
                            'rule_id' => $rule->id,
                            'map_id' => $this->map->id,
                        ])
                        ->sum('battles');
                    return new RuleData(
                        rule: $rule,
                        history: History::latest(
                            array_map(TypeHelper::int(...), $periods),
                            self::HISTORY_COUNT,
                        ),
                        trends: array_values(StatWeaponMapTrend::find()
                            ->with('weapon')
                            ->where([
                                'rule_id' => $rule->id,
                                'map_id' => $this->map->id,
                            ])
                            ->orderBy('[[battles]] DESC')
                            ->limit(5)
                            ->all()),
                        trendTotalBattles: $total === null ? 0 : TypeHelper::int($total),
                    );
                },
                $mode->rules,
            );
            usort($tmp, static fn (RuleData $a, RuleData $b): int => strnatcasecmp(
                Yii::t('app-rule', $a->rule->name),
                Yii::t('app-rule', $b->rule->name),
            ));
            $rules = array_merge($rules, $tmp);
        }
        return $rules;
        // }}}
    }

    private static function http404(): never
    {
        throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
    }
}
