<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use ParagonIE\ConstantTime\Base32;
use RangeException;
use yii\base\Model;
use yii\helpers\ArrayHelper;

use function is_string;
use function mb_check_encoding;

final class EntireAgentForm extends Model
{
    /** @var string|array<mixed>|null */
    public mixed $b32name = null;

    #[Override]
    public function rules(): array
    {
        return [
            ['b32name', 'required'],
            ['b32name', 'match', 'pattern' => '/^[a-zA-Z2-7]+$/'],
            ['b32name', function (string $attr): void {
                // The match rule above has passed, as the rule is skipped on its error
                $value = ArrayHelper::getValue($this, $attr);
                if (!is_string($value)) {
                    return;
                }

                try {
                    $decoded = Base32::decode($value);
                    if ($decoded === '') {
                        $this->addError($attr, 'invalid name');
                        return;
                    }
                } catch (RangeException $e) {
                    $this->addError($attr, 'invalid name');
                    return;
                }

                if (!mb_check_encoding($decoded, 'UTF-8')) {
                    $this->addError($attr, 'broken encoding');
                    return;
                }

                if (StatAgentUser::findOne(['agent' => $decoded]) === null) {
                    $this->addError($attr, 'not found');
                    return;
                }
            },
            ],
        ];
    }
}
