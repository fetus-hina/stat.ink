<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\helpers\db\IntegerRange;
use yii\base\Model;

final class ApiV2BattleListForm extends Model
{
    use ValidateDataTrait;

    /** @var string|array<mixed>|null */
    public mixed $screen_name = null;
    /** @var string|array<mixed>|null */
    public mixed $only = null;
    /** @var string|array<mixed>|null */
    public mixed $newer_than = null;
    /** @var string|array<mixed>|null */
    public mixed $older_than = null;
    /** @var string|array<mixed>|null */
    public mixed $order = null;
    /** @var string|array<mixed>|null */
    public mixed $count = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['screen_name'], 'required',
                'when' => static fn (self $model): bool => ($model->only === 'splatnet_number') ||
                    ($model->order === 'splatnet_asc') ||
                    ($model->order === 'splatnet_desc'),
            ],
            [['screen_name'], 'string'],
            [['screen_name'], 'exist', 'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['screen_name' => 'screen_name'],
            ],
            [['only'], 'string'],
            [['only'], 'in',
                'range' => [
                    'splatnet_number',
                ],
            ],
            [['newer_than', 'older_than'], 'integer', 'min' => 1],
            // The upper bound is another rule, skipped after an error of the rule above
            [['newer_than', 'older_than'], 'integer', 'max' => IntegerRange::BIGINT_MAX],
            [['order'], 'string'],
            [['order'], 'in',
                'range' => [
                    'asc',
                    'desc',
                    'splatnet_asc',
                    'splatnet_desc',
                ],
            ],
            [['count'], 'integer', 'min' => 1, 'max' => 50,
                'when' => static fn (self $model): bool => $model->only !== 'splatnet_number',
            ],
            [['count'], 'integer', 'min' => 1, 'max' => 1000,
                'when' => static fn (self $model): bool => $model->only === 'splatnet_number',
            ],
        ];
    }
}
