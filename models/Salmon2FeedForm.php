<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\base\Model;

final class Salmon2FeedForm extends Model
{
    use ValidateDataTrait;

    /**
     * @var string|null
     */
    public mixed $lang = null;
    /**
     * @var string|null
     */
    public mixed $screen_name = null;
    /**
     * @var string|null
     */
    public mixed $type = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['lang', 'screen_name', 'type'], 'required'],
            [['lang'], 'exist',
                'targetClass' => Language::class,
                'targetAttribute' => 'lang',
            ],
            [['screen_name'], 'exist',
                'targetClass' => User::class,
                'targetAttribute' => 'screen_name',
            ],
            [['type'], 'in', 'range' => ['atom', 'rss']],
        ];
    }
}
