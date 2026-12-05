<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\base\Model;

use function sprintf;

final class Weapon2StageFilterForm extends Model
{
    /**
     * @var string|null
     */
    public mixed $result = null;
    /**
     * @var string|null
     */
    public mixed $rank = null;
    /**
     * @var string|null
     */
    public mixed $version = null;

    #[Override]
    public function formName(): string
    {
        return 'stages';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['result', 'rank', 'version'], 'string'],
            [['result'], 'in', 'range' => ['win', 'lose']],
            [['rank'], 'exist', 'skipOnError' => true,
                'targetClass' => RankGroup2::class,
                'targetAttribute' => 'key',
            ],
            [['version'], 'exist', 'skipOnError' => true,
                'targetClass' => SplatoonVersion2::class,
                'targetAttribute' => 'tag',
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'result' => 'Result',
            'rank' => 'Rank',
            'version' => 'Version',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toQueryParams(string|false $formName = false): array
    {
        if ($formName === false) {
            $formName = $this->formName();
        }

        $ret = [];
        $push = static function (string $key, mixed $value) use ($formName, &$ret): void {
            if ($formName !== '') {
                $key = sprintf('%s[%s]', $formName, $key);
            }
            $ret[$key] = $value;
        };
        foreach ($this->attributes as $key => $value) {
            $push($key, $value);
        }
        return $ret;
    }
}
