<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SalmonBossAppearance2JsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_boss_appearance2".
 *
 * @property int $salmon_id
 * @property int $boss_id
 * @property int $count
 *
 * @property SalmonBoss2 $boss
 * @property Salmon2 $salmon
 */
final class SalmonBossAppearance2 extends ActiveRecord
{
    use SalmonBossAppearance2JsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_boss_appearance2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['salmon_id', 'boss_id', 'count'], 'required'],
            [['salmon_id', 'boss_id', 'count'], 'default', 'value' => null],
            [['salmon_id', 'boss_id', 'count'], 'integer'],
            [['salmon_id', 'boss_id'], 'unique', 'targetAttribute' => ['salmon_id', 'boss_id']],
            [['salmon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Salmon2::class, 'targetAttribute' => ['salmon_id' => 'id']],
            [['boss_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonBoss2::class, 'targetAttribute' => ['boss_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'salmon_id' => 'Salmon ID',
            'boss_id' => 'Boss ID',
            'count' => 'Count',
        ];
    }

    /**
     * @return ActiveQuery<SalmonBoss2>
     */
    public function getBoss(): ActiveQuery
    {
        return $this->hasOne(SalmonBoss2::class, ['id' => 'boss_id']);
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getSalmon(): ActiveQuery
    {
        return $this->hasOne(Salmon2::class, ['id' => 'salmon_id']);
    }
}
