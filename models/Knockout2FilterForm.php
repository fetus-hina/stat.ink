<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use yii\base\Model;

final class Knockout2FilterForm extends Model
{
    /** @var string|array<mixed>|null */
    public mixed $lobby = null;
    /** @var string|array<mixed>|null */
    public mixed $rank = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['lobby', 'rank'], 'string'],
            [['lobby', 'rank'], 'trim'],
            [['lobby'], 'in',
                'range' => [
                    'standard',
                    'squad',
                    'squad_2',
                    'squad_4',
                ],
            ],
            [['rank'], 'exist',
                'targetClass' => RankGroup2::class,
                'targetAttribute' => 'key',
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'lobby' => Yii::t('app', 'Lobby'),
            'rank' => Yii::t('app', 'Rank'),
        ];
    }
}
