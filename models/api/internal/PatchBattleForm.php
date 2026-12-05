<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\internal;

use Override;
use RuntimeException;
use app\components\helpers\TypeHelper;
use yii\base\Model;

use function preg_last_error_msg;
use function preg_replace;
use function trim;

final class PatchBattleForm extends Model
{
    /**
     * @var string|array<mixed>|null
     */
    public mixed $link_url = null;
    /**
     * @var string|array<mixed>|null
     */
    public mixed $note = null;
    /**
     * @var string|array<mixed>|null
     */
    public mixed $private_note = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['link_url'], 'url'],
            [['note', 'private_note'], 'string'],
            [['note', 'private_note'], 'filter',
                'filter' => static function (mixed $value): ?string {
                    $value = TypeHelper::stringOrEmpty($value);
                    $value = preg_replace('/\x0d\x0a|\x0d|\x0a/', "\n", $value)
                        ?? throw new RuntimeException(preg_last_error_msg());
                    $value = preg_replace('/(?:\x0d\x0a|\x0d|\x0a){3,}/', "\n\n", $value)
                        ?? throw new RuntimeException(preg_last_error_msg());
                    $value = trim($value);
                    return $value === '' ? null : $value;
                },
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
