<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\Behavior;
use app\attributes\ExternalRules;
use app\attributes\InjectTo;
use app\components\behaviors\JsonObjectBehavior;
use app\models\Battle2;
use app\models\Battle2Splatnet;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;

use function is_object;
use function is_string;
use function json_validate;

/**
 * Keeps the JSON of SplatNet of a battle as an object
 *
 * @property Battle2 $battle
 */
#[InjectTo([Battle2Splatnet::class])]
#[Behavior(JsonObjectBehavior::class, config: ['attributes' => ['json']])]
#[ExternalRules(ExternalRules::APPEND, 'jsonRules')]
trait Battle2SplatnetTrait
{
    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle2::class, ['id' => 'id']);
    }

    public function validateJson(string $attr, mixed $params): void
    {
        if ($this->hasErrors($attr)) {
            return;
        }

        // Only an object or a JSON string is valid (a number such as 123 is not the data of SplatNet)
        $value = ArrayHelper::getValue($this, $attr);
        if (!is_object($value) && !(is_string($value) && json_validate($value))) {
            $this->addError($attr, 'Invalid or malformed JSON');
        }
    }

    /**
     * @return list<array<mixed>>
     */
    private function jsonRules(): array
    {
        return [
            [['json'], 'validateJson'],
        ];
    }
}
