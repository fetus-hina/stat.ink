<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Throwable;
use Yii;
use app\attributes\CustomQuery;
use app\attributes\ExternalRules;
use app\attributes\InjectTo;
use app\models\BlogEntry;
use app\models\query\BlogEntryQuery;
use jp3cki\uuid\Uuid;
use yii\helpers\ArrayHelper;

use function is_string;

#[InjectTo([BlogEntry::class])]
#[CustomQuery(BlogEntryQuery::class)]
#[ExternalRules(ExternalRules::PREPEND, 'uuidRules')]
trait BlogEntryTrait
{
    /**
     * Normalizes the UUID before the generated rules check it, such as for its uniqueness
     *
     * @return list<array<mixed>>
     */
    private function uuidRules(): array
    {
        return [
            [['uuid'],
                function (string $attribute): void {
                    $value = ArrayHelper::getValue($this, $attribute);
                    if ($this->hasErrors($attribute) || !is_string($value)) {
                        return;
                    }
                    // error check and normalize
                    try {
                        Yii::configure($this, [$attribute => new Uuid($value)->__toString()]);
                    } catch (Throwable $e) {
                        $this->addError($attribute, 'invalid uuid given');
                        return;
                    }
                },
            ],
        ];
    }
}
