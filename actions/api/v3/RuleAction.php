<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v3;

use Override;
use app\actions\api\v3\traits\ApiInitializerTrait;
use app\components\formatters\api\v3\RuleApiFormatter;
use app\models\Rule3;
use yii\base\Action;

use function array_map;
use function array_values;

use const SORT_ASC;

final class RuleAction extends Action
{
    use ApiInitializerTrait;

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->apiInit();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function run(bool $full = false): array
    {
        return array_values(array_map(
            static fn (Rule3 $model): array => RuleApiFormatter::toJson($model, $full),
            Rule3::find()
                ->with(['rule3Aliases'])
                ->orderBy(['rank' => SORT_ASC])
                ->all(),
        ));
    }
}
