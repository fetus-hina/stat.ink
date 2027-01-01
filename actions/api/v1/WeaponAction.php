<?php

/**
 * @copyright Copyright (C) 2015-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v1;

use Override;
use Yii;
use app\enums\HttpStatus;
use app\models\Weapon;
use app\models\api\v1\WeaponGetForm;
use yii\web\ViewAction as BaseAction;

use function array_map;

final class WeaponAction extends BaseAction
{
    /**
     * @return array<mixed>
     */
    #[Override]
    public function run(): array
    {
        $response = Yii::$app->getResponse();
        $response->format = 'json';

        $form = new WeaponGetForm();
        $form->load(Yii::$app->getRequest()->get(), '');
        if (!$form->validate()) {
            $response->statusCode = HttpStatus::BadRequest->value;
            return [
                'error' => $form->getErrors(),
            ];
        }

        $query = Weapon::find()
            ->with(['type', 'subweapon', 'special'])
            ->orderBy('[[id]]');
        $form->filterQuery($query);

        return array_map(
            static fn ($weapon): array => $weapon->toJsonArray(),
            $query->all(),
        );
    }
}
