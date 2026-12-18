<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\BattleImage2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle_image2".
 *
 * @property int $id
 * @property int $battle_id
 * @property int $type_id
 * @property string $filename
 * @property int $bucket_id
 *
 * @property Battle2 $battle
 * @property ImageBucket $bucket
 * @property BattleImageType $type
 */
final class BattleImage2 extends ActiveRecord
{
    use BattleImage2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle_image2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['bucket_id'], 'default', 'value' => 1],
            [['battle_id', 'type_id', 'filename'], 'required'],
            [['battle_id', 'type_id', 'bucket_id'], 'default', 'value' => null],
            [['battle_id', 'type_id', 'bucket_id'], 'integer'],
            [['filename'], 'string', 'max' => 64],
            [['battle_id', 'type_id'], 'unique', 'targetAttribute' => ['battle_id', 'type_id']],
            [['filename'], 'unique'],
            [['battle_id'], 'exist', 'skipOnError' => true, 'targetClass' => Battle2::class, 'targetAttribute' => ['battle_id' => 'id']],
            [['type_id'], 'exist', 'skipOnError' => true, 'targetClass' => BattleImageType::class, 'targetAttribute' => ['type_id' => 'id']],
            [['bucket_id'], 'exist', 'skipOnError' => true, 'targetClass' => ImageBucket::class, 'targetAttribute' => ['bucket_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'battle_id' => 'Battle ID',
            'type_id' => 'Type ID',
            'filename' => 'Filename',
            'bucket_id' => 'Bucket ID',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle2::class, ['id' => 'battle_id']);
    }

    /**
     * @return ActiveQuery<ImageBucket>
     */
    public function getBucket(): ActiveQuery
    {
        return $this->hasOne(ImageBucket::class, ['id' => 'bucket_id']);
    }

    /**
     * @return ActiveQuery<BattleImageType>
     */
    public function getType(): ActiveQuery
    {
        return $this->hasOne(BattleImageType::class, ['id' => 'type_id']);
    }
}
