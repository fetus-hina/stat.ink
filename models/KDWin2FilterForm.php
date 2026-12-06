<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\base\Model;

final class KDWin2FilterForm extends Model
{
    /** @var string|array<mixed>|null */
    public mixed $map = null;
    /** @var string|array<mixed>|null */
    public mixed $weapon = null;
    /** @var string|array<mixed>|null */
    public mixed $rank = null;
    /** @var string|array<mixed>|null */
    public mixed $version = null;

    #[Override]
    public function formName(): string
    {
        return 'filter';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['map', 'weapon', 'rank', 'version'], 'string'],
            [['map'], 'exist',
                'skipOnError' => true,
                'targetClass' => Map2::class,
                'targetAttribute' => 'key',
            ],
            [['weapon'], 'exist',
                'skipOnError' => true,
                'targetClass' => WeaponType2::class,
                'targetAttribute' => 'key',
            ],
            [['rank'], 'exist',
                'skipOnError' => true,
                'targetClass' => RankGroup2::class,
                'targetAttribute' => 'key',
            ],
            [['version'], 'exist',
                'skipOnError' => true,
                'targetClass' => SplatoonVersionGroup2::class,
                'targetAttribute' => 'tag',
                'when' => fn (): bool => $this->version !== '*',
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
        ];
    }
}
