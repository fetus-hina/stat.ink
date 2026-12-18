<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\helpers\TypeHelper;
use yii\base\Model;

/**
 * @property-read Weapon|null $weaponModel
 */
final class BattleRerecognizePlayerForm extends Model
{
    /**
     * @var string|null
     */
    public mixed $is_me = null;
    /**
     * @var string|null
     */
    public mixed $team = null;
    /**
     * @var int|string|null
     */
    public mixed $rank_in_team = null;
    /**
     * @var int|string|null
     */
    public mixed $level = null;
    /**
     * @var string|null
     */
    public mixed $rank = null;
    /**
     * @var string|null
     */
    public mixed $weapon = null;
    /**
     * @var int|string|null
     */
    public mixed $kill = null;
    /**
     * @var int|string|null
     */
    public mixed $death = null;
    /**
     * @var int|string|null
     */
    public mixed $point = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['is_me', 'team', 'rank_in_team'], 'required'],
            [['is_me'], 'boolean', 'trueValue' => 'yes', 'falseValue' => 'no'],
            [['team'], 'in', 'range' => ['my', 'his']],
            [['rank_in_team'], 'integer', 'min' => 1, 'max' => 4],
            [['level'], 'integer', 'min' => 1, 'max' => 50],
            [['rank'], 'in', 'range' => ['c-', 'c', 'c+', 'b-', 'b', 'b+', 'a-', 'a', 'a+', 's', 's+']],
            [['weapon'], 'exist',
                'targetClass' => Weapon::class,
                'targetAttribute' => 'key',
            ],
            [['kill', 'death'], 'integer', 'min' => 0, 'max' => 99],
            [['point'], 'integer', 'min' => 0],
        ];
    }

    public function getWeaponModel(): ?Weapon
    {
        return !TypeHelper::isBlank($this->weapon)
            ? Weapon::findOne(['key' => $this->weapon])
            : null;
    }
}
