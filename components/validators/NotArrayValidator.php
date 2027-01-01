<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\validators;

use Override;
use app\components\helpers\TypeHelper;
use yii\validators\Validator;

use function is_array;

/**
 * Rejects an array for a scalar attribute
 *
 * Built-in validators skip [] as an empty value, so it reached the code that expects a scalar.
 */
final class NotArrayValidator extends Validator
{
    /**
     * @var bool
     */
    #[Override]
    public $skipOnEmpty = false;

    #[Override]
    public function init(): void
    {
        parent::init();
        if ($this->message === null) {
            $this->message = '{attribute} must not be an array.';
        }
    }

    /**
     * @inheritdoc
     * @return array{string, array<string, mixed>}|null
     */
    #[Override]
    protected function validateValue($value): ?array
    {
        return is_array($value) ? [TypeHelper::string($this->message), []] : null;
    }
}
