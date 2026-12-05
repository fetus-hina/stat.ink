<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v1;

use Override;
use Yii;
use app\models\Gear;
use app\models\api\v1\GearGetForm;
use yii\web\ViewAction as BaseAction;

use function array_map;

final class GearAction extends BaseAction
{
    /**
     * @return array<mixed>
     */
    #[Override]
    public function run(): array
    {
        $response = Yii::$app->getResponse();
        $response->format = 'json';

        $form = new GearGetForm();
        $form->load(Yii::$app->getRequest()->get(), '');
        if (!$form->validate()) {
            $response->statusCode = 400;
            return [
                'error' => $form->getErrors(),
            ];
        }

        $query = Gear::find()
            ->with([
                'type',
                'ability',
                'brand',
                'brand.strength',
                'brand.weakness',
            ])
            ->orderBy('{{gear}}.[[id]]');
        $form->filterQuery($query);

        return array_map(
            static fn ($gear): array => $gear->toJsonArray(),
            $query->all(),
        );
    }
}
