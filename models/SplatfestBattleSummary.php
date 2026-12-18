<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "splatfest_battle_summary".
 *
 * @property int $fest_id
 * @property-read string $timestamp
 * @property-write string|ExpressionInterface $timestamp
 * @property int $alpha_win
 * @property int $alpha_lose
 * @property int $bravo_win
 * @property int $bravo_lose
 * @property-read string $summarized_at
 * @property-write string|ExpressionInterface $summarized_at
 *
 * @property Splatfest $fest
 */
final class SplatfestBattleSummary extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatfest_battle_summary';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['fest_id', 'timestamp', 'alpha_win', 'alpha_lose', 'bravo_win', 'bravo_lose', 'summarized_at'], 'required'],
            [['fest_id', 'alpha_win', 'alpha_lose', 'bravo_win', 'bravo_lose'], 'default', 'value' => null],
            [['fest_id', 'alpha_win', 'alpha_lose', 'bravo_win', 'bravo_lose'], 'integer'],
            [['timestamp', 'summarized_at'], 'safe'],
            [['fest_id', 'timestamp'], 'unique', 'targetAttribute' => ['fest_id', 'timestamp']],
            [['fest_id'], 'exist', 'skipOnError' => true, 'targetClass' => Splatfest::class, 'targetAttribute' => ['fest_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'fest_id' => 'Fest ID',
            'timestamp' => 'Timestamp',
            'alpha_win' => 'Alpha Win',
            'alpha_lose' => 'Alpha Lose',
            'bravo_win' => 'Bravo Win',
            'bravo_lose' => 'Bravo Lose',
            'summarized_at' => 'Summarized At',
        ];
    }

    /**
     * @return ActiveQuery<Splatfest>
     */
    public function getFest(): ActiveQuery
    {
        return $this->hasOne(Splatfest::class, ['id' => 'fest_id']);
    }
}
