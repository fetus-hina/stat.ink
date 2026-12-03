<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\base\Model;

final class KDWin3FilterForm extends Model
{
    public ?string $lobby = null;
    public ?string $season = null;

    /**
     * @inheritdoc
     */
    #[Override]
    public function formName()
    {
        return 'filter';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['lobby', 'season'], 'string'],
            [['lobby'], 'exist', 'skipOnError' => true,
                'targetClass' => Lobby3::class,
                'targetAttribute' => 'key',
            ],
            [['season'], 'exist', 'skipOnError' => true,
                'targetClass' => Season3::class,
                'targetAttribute' => 'key',
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels()
    {
        return [];
    }
}
