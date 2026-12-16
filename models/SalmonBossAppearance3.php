<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_boss_appearance3".
 *
 * @property int $salmon_id
 * @property int $boss_id
 * @property int $appearances
 * @property int $defeated
 * @property int $defeated_by_me
 *
 * @property SalmonBoss3 $boss
 * @property Salmon3 $salmon
 */
final class SalmonBossAppearance3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_boss_appearance3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['salmon_id', 'boss_id', 'appearances', 'defeated', 'defeated_by_me'], 'required'],
            [['salmon_id', 'boss_id', 'appearances', 'defeated', 'defeated_by_me'], 'default', 'value' => null],
            [['salmon_id', 'boss_id', 'appearances', 'defeated', 'defeated_by_me'], 'integer'],
            [['salmon_id', 'boss_id'], 'unique', 'targetAttribute' => ['salmon_id', 'boss_id']],
            [['salmon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Salmon3::class, 'targetAttribute' => ['salmon_id' => 'id']],
            [['boss_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonBoss3::class, 'targetAttribute' => ['boss_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'salmon_id' => 'Salmon ID',
            'boss_id' => 'Boss ID',
            'appearances' => 'Appearances',
            'defeated' => 'Defeated',
            'defeated_by_me' => 'Defeated By Me',
        ];
    }

    /**
     * @return ActiveQuery<SalmonBoss3>
     */
    public function getBoss(): ActiveQuery
    {
        return $this->hasOne(SalmonBoss3::class, ['id' => 'boss_id']);
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon(): ActiveQuery
    {
        return $this->hasOne(Salmon3::class, ['id' => 'salmon_id']);
    }
}
