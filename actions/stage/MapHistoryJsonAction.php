<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\stage;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\Map;
use app\models\PeriodMap;
use app\models\Rule;
use yii\db\Query;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

final class MapHistoryJsonAction extends BaseAction
{
    public ?Map $map = null;
    public ?Rule $rule = null;

    #[Override]
    public function init(): void
    {
        parent::init();

        Yii::$app->response->format = 'json';

        $req = Yii::$app->request;
        $this->map = Map::findOne(['key' => $req->get('map')]);
        $this->rule = Rule::findOne(['key' => $req->get('rule')]);
        if ($this->map === null || $this->rule === null) {
            self::http404();
            return;
        }
    }

    /**
     * @return array<string, int>
     */
    #[Override]
    public function run(): array
    {
        $query = new Query()
            ->select([
                'date' => 'CAST(period_to_timestamp([[period]]) as DATE)',
                'count' => 'COUNT(*)',
            ])
            ->from(PeriodMap::tableName())
            ->where([
                'map_id' => $this->map?->id,
                'rule_id' => $this->rule?->id,
            ])
            ->groupBy('CAST(period_to_timestamp([[period]]) as DATE)')
            ->orderBy('date ASC');
        $ret = [];
        foreach ($query->all() as $row) {
            $row = TypeHelper::array($row);
            $ret[TypeHelper::string($row['date'])] = TypeHelper::int($row['count']);
        }
        return $ret;
    }

    private static function http404(): void
    {
        throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
    }
}
