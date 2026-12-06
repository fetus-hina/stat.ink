<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use Override;
use app\components\validators\NotArrayValidator;
use app\models\Rank;
use app\models\Weapon;
use yii\base\Model;

use function array_keys;

final class PostBattlePlayerForm extends Model
{
    public mixed $team = null;
    public mixed $is_me = null;
    public mixed $weapon = null;
    public mixed $rank = null;
    public mixed $level = null;
    public mixed $rank_in_team = null;
    public mixed $kill = null;
    public mixed $death = null;
    public mixed $point = null;
    public mixed $my_kill = null;

    #[Override]
    public function rules(): array
    {
        return [
            // Every attribute takes a scalar
            [array_keys($this->attributes), NotArrayValidator::class],
            [['team', 'is_me'], 'required'],
            [['team'], 'in', 'range' => [ 'my', 'his' ]],
            [['is_me'], 'boolean', 'trueValue' => 'yes', 'falseValue' => 'no'],
            [['weapon'], 'exist',
                'targetClass' => Weapon::class,
                'targetAttribute' => 'key',
            ],
            [['rank'], 'exist',
                'targetClass' => Rank::class,
                'targetAttribute' => 'key',
            ],
            [['level'], 'integer', 'min' => 1, 'max' => 50],
            [['rank_in_team'], 'integer', 'min' => 1, 'max' => 4],
            [['kill', 'death', 'my_kill'], 'integer', 'min' => 0],
            [['point'], 'integer', 'min' => 0],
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
