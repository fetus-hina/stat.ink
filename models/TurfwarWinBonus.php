<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\TurfwarWinBonusQuery;
use app\models\traits\TurfwarWinBonusTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "turfwar_win_bonus".
 *
 * @property int $id
 * @property int $bonus
 * @property-read string $start_at
 * @property-write string|ExpressionInterface $start_at
 *
 * @property Battle[] $battles
 */
final class TurfwarWinBonus extends ActiveRecord
{
    use TurfwarWinBonusTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'turfwar_win_bonus';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['bonus', 'start_at'], 'required'],
            [['bonus'], 'default', 'value' => null],
            [['bonus'], 'integer'],
            [['start_at'], 'safe'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'bonus' => 'Bonus',
            'start_at' => 'Start At',
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['bonus_id' => 'id']);
    }

    #[Override]
    public static function find(): TurfwarWinBonusQuery
    {
        return new TurfwarWinBonusQuery(self::class);
    }
}
