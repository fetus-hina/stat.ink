<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\base\Model;

final class ApiV1BattleListForm extends Model
{
    use ValidateDataTrait;

    /** @var string|array<mixed>|null */
    public mixed $id = null;
    /** @var string|array<mixed>|null */
    public mixed $screen_name = null;
    /** @var int|string|array<mixed>|null */
    public mixed $count = null;
    /** @var string|array<mixed>|null */
    public mixed $newer_than = null;
    /** @var string|array<mixed>|null */
    public mixed $older_than = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['id'], 'integer'],
            [['id'], 'exist',
                'targetClass' => Battle::class,
                'targetAttribute' => 'id',
            ],
            [['screen_name'], 'exist',
                'targetClass' => User::class,
                'targetAttribute' => 'screen_name',
            ],
            [['newer_than', 'older_than'], 'integer'],
            [['count'], 'default', 'value' => 10],
            [['count'], 'integer', 'min' => 1, 'max' => 100],
        ];
    }
}
