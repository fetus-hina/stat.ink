<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "image_bucket".
 *
 * @property int $id
 * @property string $name
 *
 * @property BattleImage2[] $battleImage2s
 * @property BattleImageGear3[] $battleImageGear3s
 * @property BattleImageJudge3[] $battleImageJudge3s
 * @property BattleImageResult3[] $battleImageResult3s
 * @property BattleImage[] $battleImages
 */
final class ImageBucket extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'image_bucket';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 63],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<BattleImage2>
     */
    public function getBattleImage2s(): ActiveQuery
    {
        return $this->hasMany(BattleImage2::class, ['bucket_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleImageGear3>
     */
    public function getBattleImageGear3s(): ActiveQuery
    {
        return $this->hasMany(BattleImageGear3::class, ['bucket_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleImageJudge3>
     */
    public function getBattleImageJudge3s(): ActiveQuery
    {
        return $this->hasMany(BattleImageJudge3::class, ['bucket_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleImageResult3>
     */
    public function getBattleImageResult3s(): ActiveQuery
    {
        return $this->hasMany(BattleImageResult3::class, ['bucket_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getBattleImages(): ActiveQuery
    {
        return $this->hasMany(BattleImage::class, ['bucket_id' => 'id']);
    }
}
