<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use yii\base\Behavior;
use yii\base\Model;
use yii\helpers\ArrayHelper;

use function trim;
use function vsprintf;

final class FixAttributesBehavior extends Behavior
{
    // $attributes = [
    //   'attrName' => [
    //     'wrong' => 'fixed',
    //     'wrong2' => 'fixed2',
    //   ],
    // ]
    /**
     * @var array<string, array<string, string>>
     */
    public array $attributes;
    public string $trigger = Model::EVENT_BEFORE_VALIDATE;

    /**
     * @return array<string, callable|string>
     */
    #[Override]
    public function events(): array
    {
        return [
            $this->trigger => $this->doFix(...),
        ];
    }

    public function doFix(): void
    {
        $owner = TypeHelper::instanceOf($this->owner, Model::class);
        foreach ($this->attributes as $attrName => $fixData) {
            $value = TypeHelper::stringOrNull(ArrayHelper::getValue($owner, $attrName));
            if ($value === null) {
                // Empty, or not a key; the validation rules report it
                continue;
            }

            $key = trim($value);
            if (isset($fixData[$key])) {
                Yii::configure($owner, [$attrName => $fixData[$key]]);
                Yii::info(
                    vsprintf('%s fixed %s to %s', [
                        $attrName,
                        $value,
                        $fixData[$key],
                    ]),
                    __METHOD__,
                );
            }
        }
    }
}
