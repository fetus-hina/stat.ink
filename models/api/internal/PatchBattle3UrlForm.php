<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\internal;

use Override;
use yii\base\Model;

final class PatchBattle3UrlForm extends Model
{
    /**
     * @var string|null
     */
    public mixed $link_url = null;

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['link_url'], 'string'],
            [['link_url'], 'url',
                'validSchemes' => ['http', 'https'],
                'defaultScheme' => null,
                'enableIDN' => false,
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
        ];
    }
}
