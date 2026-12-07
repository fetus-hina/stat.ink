<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\validators;

use Override;
use yii\helpers\ArrayHelper;
use yii\validators\EachValidator;

use function count;
use function is_countable;

final class ArrayValidator extends EachValidator
{
    public ?int $min = null;
    public ?int $max = null;

    public string $tooBig;
    public string $tooSmall;

    #[Override]
    public function init(): void
    {
        parent::init();

        if (!isset($this->tooBig)) {
            $this->tooBig = '{attribute} must not contain more than {max} elements';
        }

        if (!isset($this->tooSmall)) {
            $this->tooSmall = '{attribute} must contain at least {min} elements';
        }
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function validateAttribute($model, $attribute): void
    {
        $arrayOfValues = ArrayHelper::getValue($model, $attribute);
        if (is_countable($arrayOfValues)) {
            if ($this->min !== null && count($arrayOfValues) < $this->min) {
                $this->addError($model, $attribute, $this->tooSmall, ['min' => $this->min]);
                return;
            }

            if ($this->max !== null && count($arrayOfValues) > $this->max) {
                $this->addError($model, $attribute, $this->tooBig, ['max' => $this->max]);
                return;
            }
        }

        parent::validateAttribute($model, $attribute);
    }

    /**
     * @inheritdoc
     * @return array{string, array<string, mixed>}|null
     */
    #[Override]
    protected function validateValue($value): ?array
    {
        if (is_countable($value)) {
            if ($this->min !== null && count($value) < $this->min) {
                return [$this->tooSmall, ['min' => $this->min]];
            }

            if ($this->max !== null && count($value) > $this->max) {
                return [$this->tooBig, ['max' => $this->max]];
            }
        }

        return parent::validateValue($value);
    }
}
