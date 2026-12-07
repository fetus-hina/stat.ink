<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\validators;

use Override;
use Yii;
use yii\helpers\ArrayHelper;
use yii\validators\Validator;

use function array_shift;
use function is_array;
use function is_string;
use function mb_strlen;

final class BattleAgentVariable3Validator extends Validator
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
        $errors = $this->validateValueImpl(ArrayHelper::getValue($model, $attribute));
        if ($errors === []) {
            return;
        }

        foreach ($errors as $error) {
            $this->addError($model, $attribute, $error);
        }
    }

    /**
     * @inheritdoc
     * @return array{string, array<string, mixed>}|null
     */
    #[Override]
    protected function validateValue($value): ?array
    {
        $errors = $this->validateValueImpl($value);
        if ($errors === []) {
            return null;
        }

        return [array_shift($errors), []];
    }

    /**
     * @return string[]
     */
    private function validateValueImpl(mixed $value): array
    {
        if (
            $value === null ||
            (is_array($value) && $value === []) // empty array
        ) {
            return [];
        }

        if (
            !is_array($value) ||
            !ArrayHelper::isAssociative($value)
        ) {
            return ['{attribute} is invalid. (must be map<string, string>)'];
        }

        foreach ($value as $k => $v) {
            if (!is_string($k) || !is_string($v)) {
                return ['{attribute} is invalid. (must be map<string, string>)'];
            }

            if (mb_strlen($k, 'UTF-8') > 63) {
                return ['{attribute} has a too-long key (max 63)'];
            }

            if (mb_strlen($v, 'UTF-8') > 255) {
                return ['{attribute} has a too-long value (max 255)'];
            }
        }

        return [];
    }
}
