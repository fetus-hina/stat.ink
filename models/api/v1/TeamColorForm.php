<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use Override;
use app\components\helpers\Color;
use app\components\helpers\TypeHelper;
use app\components\validators\NotArrayValidator;
use yii\base\Model;
use yii\helpers\ArrayHelper;
use yii\validators\NumberValidator;

use function array_is_list;
use function count;
use function is_array;

final class TeamColorForm extends Model
{
    public mixed $hue = null;
    public mixed $rgb = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['hue'], NotArrayValidator::class],
            // Battle stores the hue as an integer (a fraction used to cause an internal error on saving)
            [['hue'], 'integer', 'min' => 0, 'max' => 360],
            // The color is stored as RGB, so it is required ([] used to cause an internal error)
            [['rgb'], 'required', 'isEmpty' => static fn (mixed $value): bool => $value === null || $value === ''],
            [['rgb'], 'validateRgb', 'skipOnEmpty' => false],
            [['rgb'], 'makeHue'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
        ];
    }

    public function validateRgb(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }
        $value = ArrayHelper::getValue($this, $attribute);
        if (!is_array($value)) {
            $this->addError($attribute, "{$attribute} must be an array.");
            return;
        }
        if (!array_is_list($value)) {
            $this->addError($attribute, "{$attribute} must be an array, not a map.");
            return;
        }
        if (count($value) !== 3) {
            $this->addError($attribute, "{$attribute} must have 3 values.");
            return;
        }

        $numberValidator = new NumberValidator();
        $numberValidator->integerOnly = true;
        $numberValidator->min = 0;
        $numberValidator->max = 255;
        foreach ($value as $v) {
            $error = null;
            if (!$numberValidator->validate($v, $error)) {
                $this->addError($attribute, TypeHelper::string($error));
                return;
            }
        }
    }

    public function makeHue(): void
    {
        if ($this->hasErrors() || TypeHelper::stringOrEmpty($this->hue) !== '') {
            return;
        }
        if (!is_array($this->rgb) || count($this->rgb) !== 3 || !array_is_list($this->rgb)) {
            return;
        }
        [$r, $g, $b] = $this->rgb;
        $this->hue = Color::getHueFromRGB(
            InputValueHelper::colorComponent($r),
            InputValueHelper::colorComponent($g),
            InputValueHelper::colorComponent($b),
        );
    }
}
