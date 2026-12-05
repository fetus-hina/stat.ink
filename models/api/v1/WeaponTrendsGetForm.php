<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use Override;
use app\models\Map;
use app\models\Rule;
use yii\base\Model;

/**
 * @property-read int|null $mapId
 * @property-read int|null $ruleId
 */
final class WeaponTrendsGetForm extends Model
{
    /** @var mixed */
    public $rule;
    /** @var mixed */
    public $map;

    #[Override]
    public function rules(): array
    {
        return [
            [['rule', 'map'], 'required'],
            [['rule'], 'exist',
                'targetClass' => Rule::class,
                'targetAttribute' => 'key',
            ],
            [['map'], 'exist',
                'targetClass' => Map::class,
                'targetAttribute' => 'key',
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'rule' => 'Mode(rule) Key',
            'map' => 'Stage(map) Key',
        ];
    }

    public function getRuleId(): ?int
    {
        return Rule::findOne(['key' => $this->rule])->id ?? null;
    }

    public function getMapId(): ?int
    {
        return Map::findOne(['key' => $this->map])->id ?? null;
    }
}
