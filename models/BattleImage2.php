<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use RuntimeException;
use Yii;
use app\components\helpers\RandomFilename;
use app\components\helpers\TypeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Url;

use function file_exists;
use function is_file;
use function preg_last_error_msg;
use function preg_replace;
use function unlink;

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
 *
 * @property-read string $url
 */
final class BattleImage2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'battle_image2';
    }

    public static function generateFilename(bool $checkDupe = true): string
    {
        while (true) {
            $path = RandomFilename::generate('jpg', 1);
            if ($checkDupe) {
                if (static::findOne(['filename' => $path]) !== null) {
                    continue;
                }
                if (BattleImage::findOne(['filename' => $path]) !== null) {
                    continue;
                }
            }
            return $path;
        }
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['battle_id', 'type_id', 'filename'], 'required'],
            [['bucket_id'], 'default', 'value' => null],
            [['battle_id', 'type_id', 'bucket_id'], 'integer'],
            [['filename'], 'string', 'max' => 64],
            [['battle_id', 'type_id'], 'unique',
                'targetAttribute' => ['battle_id', 'type_id'],
                'message' => 'The combination of Battle ID and Type ID has already been taken.',
            ],
            [['filename'], 'unique'],
            [['battle_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Battle2::class,
                'targetAttribute' => ['battle_id' => 'id'],
            ],
            [['type_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => BattleImageType::class,
                'targetAttribute' => ['type_id' => 'id'],
            ],
            [['bucket_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => ImageBucket::class,
                'targetAttribute' => ['bucket_id' => 'id'],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'battle_id' => 'Battle ID',
            'bucket_id' => 'Bucket ID',
            'filename' => 'Filename',
            'id' => 'ID',
            'type_id' => 'Type ID',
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

    public function getUrl(): string
    {
        $path = Yii::getAlias('@imageurl') . '/' . $this->filename;
        return Url::to($path, true);
    }

    private ?string $deleteFilename = null;

    #[Override]
    public function beforeDelete(): bool
    {
        if (!parent::beforeDelete()) {
            return false;
        }
        $this->deleteFilename = $this->filename;
        return true;
    }

    #[Override]
    public function afterDelete(): void
    {
        if (!TypeHelper::isBlank($this->deleteFilename)) {
            $path = Yii::getAlias('@app/web/images') . '/' . $this->deleteFilename;
            foreach (['.jpg', '.lep'] as $ext) {
                $path2 = preg_replace('/\.jpg$/', $ext, $path) ?? throw new RuntimeException(preg_last_error_msg());
                if (file_exists($path2) && is_file($path2)) {
                    unlink($path2);
                }
            }
        }
        parent::afterDelete();
    }
}
