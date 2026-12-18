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
 * This is the model class for table "battle_image_result3".
 *
 * @property int $battle_id
 * @property int $bucket_id
 * @property string $filename
 *
 * @property Battle3 $battle
 * @property ImageBucket $bucket
 */
final class BattleImageResult3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'battle_image_result3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['bucket_id'], 'default', 'value' => 1],
            [['battle_id', 'filename'], 'required'],
            [['battle_id', 'bucket_id'], 'default', 'value' => null],
            [['battle_id', 'bucket_id'], 'integer'],
            [['filename'], 'string', 'max' => 64],
            [['filename'], 'unique'],
            [['battle_id'], 'unique'],
            [['battle_id'], 'exist', 'skipOnError' => true, 'targetClass' => Battle3::class, 'targetAttribute' => ['battle_id' => 'id']],
            [['bucket_id'], 'exist', 'skipOnError' => true, 'targetClass' => ImageBucket::class, 'targetAttribute' => ['bucket_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'battle_id' => 'Battle ID',
            'bucket_id' => 'Bucket ID',
            'filename' => 'Filename',
        ];
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle3::class, ['id' => 'battle_id']);
    }

    /**
     * @return ActiveQuery<ImageBucket>
     */
    public function getBucket(): ActiveQuery
    {
        return $this->hasOne(ImageBucket::class, ['id' => 'bucket_id']);
    }
}
