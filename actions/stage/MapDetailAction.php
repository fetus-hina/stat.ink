<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\stage;

use Override;
use Yii;
use app\actions\stage\map\History;
use app\components\helpers\TypeHelper;
use app\models\Map;
use app\models\Rule;
use app\models\StatWeaponMapTrend;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function array_map;
use function strnatcasecmp;
use function uasort;

final class MapDetailAction extends BaseAction
{
    public Map $map;
    public Rule $rule;

    #[Override]
    public function init(): void
    {
        parent::init();

        $req = Yii::$app->request;
        $map = Map::findOne(['key' => $req->get('map')]);
        $rule = Rule::findOne(['key' => $req->get('rule')]);
        if ($map === null || $rule === null) {
            self::http404();
        }

        $this->map = $map;
        $this->rule = $rule;
    }

    #[Override]
    public function run(): string
    {
        return $this->controller->render('map-detail', [
            'map' => $this->map,
            'maps' => $this->getMaps(),
            'rule' => $this->rule,
            'rules' => $this->getRules(),
            'history' => $this->getHistory(),
            'weapons' => $this->getWeaponData(),
        ]);
    }

    private static function http404(): never
    {
        throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
    }

    /**
     * @return array<string, string>
     */
    private function getMaps(): array
    {
        $ret = [];
        foreach (Map::find()->all() as $_) {
            $ret[$_->key] = Yii::t('app-map', $_->name);
        }
        uasort($ret, strnatcasecmp(...));
        return $ret;
    }

    /**
     * @return array<string, string>
     */
    private function getRules(): array
    {
        $ret = [];
        foreach (Rule::find()->orderBy('id')->all() as $_) {
            $ret[$_->key] = Yii::t('app-rule', $_->name);
        }
        return $ret;
    }

    /**
     * @return list<History> The latest period first
     */
    private function getHistory(): array
    {
        return History::latest(
            array_map(
                TypeHelper::int(...),
                $this->map
                    ->getPeriodMaps()
                    ->select(['period'])
                    ->andWhere(['rule_id' => $this->rule->id])
                    ->column(),
            ),
        );
    }

    /**
     * @return StatWeaponMapTrend[]
     */
    private function getWeaponData(): array
    {
        return StatWeaponMapTrend::find()
            ->with('weapon')
            ->andWhere([
                'rule_id' => $this->rule->id,
                'map_id' => $this->map->id,
            ])
            ->orderBy('[[battles]] DESC')
            ->all();
    }
}
