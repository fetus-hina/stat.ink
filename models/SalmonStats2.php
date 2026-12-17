<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\TimestampBehavior;
use app\models\traits\SalmonStats2JsonTrait;
use app\models\traits\SalmonStats2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "salmon_stats2".
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $work_count
 * @property int|null $total_golden_eggs
 * @property int|null $total_eggs
 * @property int|null $total_rescued
 * @property int|null $total_point
 * @property-read string $as_of
 * @property-write string|ExpressionInterface $as_of
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 *
 * @property User $user
 */
final class SalmonStats2 extends ActiveRecord
{
    use SalmonStats2JsonTrait;
    use SalmonStats2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_stats2';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'attributes' => [
                    'beforeInsert' => ['created_at'],
                ],
            ],
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            ...$this->asOfRules(),
            [['work_count', 'total_golden_eggs', 'total_eggs', 'total_rescued', 'total_point'], 'default', 'value' => null],
            [['user_id', 'as_of'], 'required'],
            [['user_id', 'work_count', 'total_golden_eggs', 'total_eggs', 'total_rescued', 'total_point'], 'default', 'value' => null],
            [['user_id', 'work_count', 'total_golden_eggs', 'total_eggs', 'total_rescued', 'total_point'], 'integer'],
            [['as_of', 'created_at'], 'safe'],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ...$this->countRules(),
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'work_count' => 'Work Count',
            'total_golden_eggs' => 'Total Golden Eggs',
            'total_eggs' => 'Total Eggs',
            'total_rescued' => 'Total Rescued',
            'total_point' => 'Total Point',
            'as_of' => 'As Of',
            'created_at' => 'Created At',
        ];
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
