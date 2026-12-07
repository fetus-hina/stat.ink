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
use yii\base\Action;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Request;

use function array_merge;
use function is_string;

final class BadgeAction extends Action
{
    use DataCreator;

    public function run(string $order = BadgeOrder3::Default->value): string
    {
        $screenName = TypeHelper::instanceOf(Yii::$app->request, Request::class)->get('screen_name');
        $user = User::find()
            ->andWhere(
                is_string($screenName)
                    ? ['screen_name' => $screenName]
                    : '0 = 1',
            )
            ->limit(1)
            ->one();
        if ($user === null) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }

        return TypeHelper::instanceOf($this->controller, Controller::class)
            ->render(
                'stats/badge',
                array_merge($this->createData($user), [
                    'isEditable' => Yii::$app->user->getIdentity()?->id === $user->id,
                    'isEditing' => false,
                    // An unknown order falls back to the default one
                    'order' => BadgeOrder3::tryFrom($order) ?? BadgeOrder3::Default,
                ]),
            );
    }
}
