<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v2;

use Override;
use app\components\behaviors\FixAttributesBehavior;
use app\components\behaviors\SplatnetNumberBehavior;
use app\components\behaviors\TrimAttributesBehavior;
use app\components\validators\NotArrayValidator;
use app\models\FestTitle;
use app\models\Rank2;
use app\models\Species2;
use app\models\Weapon2;
use yii\base\Model;

use function array_keys;

final class PostBattlePlayerForm extends Model
{
    /**
     * @var mixed
     */
    public $team;
    /**
     * @var mixed
     */
    public $is_me;
    /**
     * @var mixed
     */
    public $weapon;
    /**
     * @var mixed
     */
    public $level;
    /**
     * @var mixed
     */
    public $star_rank;
    /**
     * @var mixed
     */
    public $rank;
    /**
     * @var mixed
     */
    public $rank_in_team;
    /**
     * @var mixed
     */
    public $kill;
    /**
     * @var mixed
     */
    public $death;
    /**
     * @var mixed
     */
    public $kill_or_assist;
    /**
     * @var mixed
     */
    public $special;
    /**
     * @var mixed
     */
    public $point;
    /**
     * @var mixed
     */
    public $my_kill;
    /**
     * @var mixed
     */
    public $name;
    /**
     * @var mixed
     */
    public $species;
    /**
     * @var mixed
     */
    public $gender;
    /**
     * @var mixed
     */
    public $fest_title;
    /**
     * @var mixed
     */
    public $splatnet_id;
    /**
     * @var mixed
     */
    public $top_500;

    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => TrimAttributesBehavior::class,
                'targets' => array_keys($this->attributes),
            ],
            [
                'class' => SplatnetNumberBehavior::class,
                'attribute' => 'weapon',
                'tableName' => '{{weapon2}}',
            ],
            [
                'class' => FixAttributesBehavior::class,
                'attributes' => [
                    'weapon' => [
                        'manueuver' => 'maneuver', // issue #221
                        'manueuver_collabo' => 'maneuver_collabo', // issue #221
                        'publo_hue' => 'pablo_hue', // issue #301
                    ],
                    'fest_title' => [
                        'friend' => 'fiend', // issue #44
                    ],
                    'species' => [
                        'inklings' => 'inkling',
                        'octolings' => 'octoling',
                    ],
                ],
            ],
        ];
    }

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
                'targetClass' => Weapon2::class,
                'targetAttribute' => 'key',
            ],
            [['level'], 'integer', 'min' => 1, 'max' => 99],
            [['star_rank'], 'integer'],
            [['rank'], 'exist',
                'targetClass' => Rank2::class,
                'targetAttribute' => 'key',
            ],
            [['rank_in_team'], 'integer', 'min' => 1, 'max' => 4],
            [['kill', 'death', 'my_kill'], 'integer', 'min' => 0],
            [['kill_or_assist', 'special'], 'integer', 'min' => 0],
            [['point'], 'integer', 'min' => 0],
            [['name'], 'string', 'max' => 10],
            [['species'], 'exist', 'skipOnError' => true,
                'targetClass' => Species2::class,
                'targetAttribute' => 'key',
            ],
            [['gender'], 'in', 'range' => ['boy', 'girl']],
            [['fest_title'], 'string'],
            [['fest_title'], 'exist', 'skipOnError' => true,
                'targetClass' => FestTitle::class,
                'targetAttribute' => 'key',
            ],
            [['splatnet_id'], 'string', 'max' => 16],
            [['top_500'], 'boolean', 'trueValue' => 'yes', 'falseValue' => 'no'],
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
