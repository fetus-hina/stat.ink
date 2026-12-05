<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\base\Model;

final class SlackSuspendForm extends Model
{
    use ValidateDataTrait;

    /**
     * @var int|string|null
     */
    public mixed $id = null;
    /**
     * @var string|null
     */
    public mixed $suspend = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['id'], 'integer'],
            [['id'], 'exist', 'targetClass' => Slack::class, 'targetAttribute' => 'id'],
            [['suspend'], 'boolean', 'trueValue' => 'yes', 'falseValue' => 'no'],
        ];
    }
}
