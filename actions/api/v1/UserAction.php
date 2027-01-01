<?php

/**
 * @copyright Copyright (C) 2015-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v1;

use DateInterval;
use Override;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\enums\HttpStatus;
use app\models\Battle;
use app\models\User;
use yii\db\Query;
use yii\web\ViewAction as BaseAction;

use function array_shift;
use function count;
use function is_scalar;

final class UserAction extends BaseAction
{
    /**
     * @return array<mixed>|null
     */
    #[Override]
    public function run(): ?array
    {
        Yii::$app->response->format = 'json';
        $request = Yii::$app->getRequest();
        $screenName = $request->get('screen_name');

        $user = null;
        if (!TypeHelper::isBlank($screenName)) {
            if (
                !is_scalar($screenName) ||
                ($user = User::findOne(['screen_name' => $screenName])) === null
            ) {
                Yii::$app->response->statusCode = HttpStatus::BadRequest->value;
                return [
                    'error' => [
                        'screen_name' => ['not found'],
                    ],
                ];
            }
        }

        $now = DateTimeHelper::utcNow();
        $subQuery = new Query()
            ->select(['id' => 'MAX({{battle}}.[[id]])'])
            ->from('battle')
            ->andWhere(['>=', '{{battle}}.[[at]]', $now->sub(new DateInterval('P60D'))->format('Y-m-d H:i:sO')])
            ->groupBy('{{battle}}.[[user_id]]');
        if ($user !== null) {
            $subQuery->andWhere(['{{battle}}.[[user_id]]' => $user->id]);
        }

        $battles = Battle::find()
            ->andWhere(['in', '{{battle}}.[[id]]', $subQuery])
            ->with([
                'user',
                'user.userStat',
            ])
            ->limit(500)
            ->orderBy('{{battle}}.[[id]] DESC');

        $ret = [];
        foreach ($battles->each() as $model) {
            $json = $model->user->toJsonArray();
            $json['latest_battle'] = null;
            $ret[] = $json;
        }

        if ($user !== null) {
            return count($ret) >= 1 ? array_shift($ret) : null;
        }
        return $ret;
    }
}
