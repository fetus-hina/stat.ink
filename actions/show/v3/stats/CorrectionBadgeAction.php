<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\v3\stats;

use Yii;
use app\actions\show\v3\stats\badge\DataCreator;
use app\components\helpers\TypeHelper;
use app\enums\BadgeOrder3;
use app\models\User;
use app\models\UserBadge3Adjust;
use yii\base\Action;
use yii\db\Connection;
use yii\db\Transaction;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\Request;
use yii\web\Response;

use function array_merge;
use function filter_var;
use function is_array;
use function is_int;
use function is_scalar;
use function is_string;
use function preg_match;

use const FILTER_VALIDATE_INT;

final class CorrectionBadgeAction extends Action
{
    use DataCreator;

    public function run(): Response|string
    {
        if (($user = Yii::$app->user->identity) === null) {
            throw new ForbiddenHttpException();
        }

        $user = TypeHelper::instanceOf($user, User::class);
        $req = TypeHelper::instanceOf(Yii::$app->request, Request::class);
        if ($req->get('screen_name') !== $user->screen_name) {
            return TypeHelper::instanceOf($this->controller, Controller::class)
                ->redirect(
                    ['show-v3/stats-correction-badge',
                        'screen_name' => $user->screen_name,
                    ],
                );
        }

        if ($req->isPost) {
            $newData = [];
            $params = $req->post();
            foreach (is_array($params) ? $params : [] as $k => $v) {
                $v = is_scalar($v) ? filter_var($v, FILTER_VALIDATE_INT) : false;
                if (
                    is_int($v) &&
                    $v !== 0 &&
                    is_string($k) &&
                    preg_match('/^(?:rule|series|special|salmon)-/', $k) === 1
                ) {
                    $newData[$k] = $v;
                }
            }

            Yii::$app->db->transaction(
                static function (Connection $db) use ($newData, $user): void {
                    if ($newData === []) {
                        UserBadge3Adjust::deleteAll(['user_id' => $user->id]);
                        return;
                    }

                    $model = UserBadge3Adjust::find()->andWhere(['user_id' => $user->id])->limit(1)->one()
                        ?? Yii::createObject([
                            'class' => UserBadge3Adjust::class,
                            'user_id' => $user->id,
                        ]);
                    $model->data = $newData;
                    $model->save();
                },
                Transaction::READ_COMMITTED,
            );

            return TypeHelper::instanceOf($this->controller, Controller::class)
                ->redirect(
                    ['show-v3/stats-badge',
                        'screen_name' => $user->screen_name,
                    ],
                );
        }

        return TypeHelper::instanceOf($this->controller, Controller::class)
            ->render(
                'stats/badge',
                array_merge($this->createData($user), [
                    'isEditable' => true,
                    'isEditing' => true,
                    'order' => BadgeOrder3::Default,
                ]),
            );
    }
}
