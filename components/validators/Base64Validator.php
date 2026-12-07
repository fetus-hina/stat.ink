<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\validators;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use yii\helpers\ArrayHelper;
use yii\validators\Validator;

use function base64_decode;
use function base64_encode;
use function is_scalar;
use function preg_match;
use function rtrim;

final class Base64Validator extends Validator
{
    #[Override]
    public function init(): void
    {
        parent::init();
        if ($this->message === null) {
            $this->message = Yii::t('yii', '{attribute} is invalid.');
        }
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function validateAttribute($model, $attribute): void
    {
        if ($this->validateValueImpl(ArrayHelper::getValue($model, $attribute))) {
            return;
        }

        $this->addError($model, $attribute, TypeHelper::string($this->message));
    }

    /**
     * @inheritdoc
     * @return array{string, array<string, mixed>}|null
     */
    #[Override]
    protected function validateValue($value): ?array
    {
        if ($this->validateValueImpl($value)) {
            return null;
        }

        return [TypeHelper::string($this->message), []];
    }

    private function validateValueImpl(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (!is_scalar($value)) {
            return false;
        }

        $value = (string)$value;
        if (
            preg_match(
                '/^[A-Za-z0-9+\/]+=*$/',
                $value,
            ) !== 1
        ) {
            return false;
        }

        $decoded = base64_decode($value, strict: true);
        if ($decoded === false) {
            return false;
        }

        $encoded = base64_encode($decoded);
        return rtrim($value, '=') === rtrim($encoded, '=');
    }
}
