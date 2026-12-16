<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use GdImage;
use InvalidArgumentException;
use Override;
use ParagonIE\ConstantTime\Base32;
use Yii;
use app\components\helpers\AppParams;
use app\components\helpers\TypeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Connection;
use yii\helpers\FileHelper;
use yii\helpers\Url;

use function dirname;
use function imagealphablending;
use function imagecopyresampled;
use function imagecreatefromstring;
use function imagecreatetruecolor;
use function imagefill;
use function imagepng;
use function imagesavealpha;
use function imagesx;
use function imagesy;
use function min;
use function random_bytes;
use function sprintf;
use function substr;
use function unlink;
use function vsprintf;

use const PNG_ALL_FILTERS;

/**
 * This is the model class for table "user_icon".
 *
 * @property int $user_id
 * @property string $filename
 *
 * @property string $url
 * @property string $absUrl
 *
 * @property User $user
 */
final class UserIcon extends ActiveRecord
{
    public const int ICON_WIDTH = 500;
    public const int ICON_HEIGHT = 500;

    private ?string $mode = null;
    private ?GdImage $imageResource = null;

    public static function createNew(int $userId, string $binary): static
    {
        $gd = static::resizeImage($binary);
        $obj = Yii::createObject([
            'class' => static::class,
            'user_id' => $userId,
            'filename' => static::createNewFileName(),
        ]);
        $obj->mode = 'new';
        $obj->imageResource = $gd;
        static::getDb()->on(Connection::EVENT_COMMIT_TRANSACTION, $obj->onCommit(...));
        return $obj;
    }

    protected static function createNewFileName(): string
    {
        while (true) {
            $fileName = Base32::encodeUnpadded(random_bytes(16));
            $filePath = sprintf('%s/%s.png', substr($fileName, 0, 2), $fileName);

            $count = static::find()->where(['filename' => $filePath])->count();
            if ($count === 0) {
                return $filePath;
            }
        }
    }

    protected static function resizeImage(string $binary): GdImage
    {
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- broken image data warns; the result tells it
        if (($in = @imagecreatefromstring($binary)) === false) {
            throw new InvalidArgumentException('Could not read the image');
        }
        $out = imagecreatetruecolor(self::ICON_WIDTH, self::ICON_HEIGHT);
        $inSize = min(imagesx($in), imagesy($in));
        $inX = (int)(imagesx($in) / 2 - $inSize / 2);
        $inY = (int)(imagesy($in) / 2 - $inSize / 2);
        imagefill($out, 0, 0, 0xffffff);
        imagesavealpha($out, false);
        imagealphablending($out, true);
        imagecopyresampled(
            $out,
            $in,
            0,
            0,
            $inX,
            $inY,
            static::ICON_WIDTH,
            static::ICON_HEIGHT,
            $inSize,
            $inSize,
        );
        return $out;
    }

    #[Override]
    public static function tableName(): string
    {
        return 'user_icon';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'filename'], 'required'],
            [['user_id'], 'integer'],
            [['filename'], 'string', 'max' => 64],
            [['filename'], 'unique'],
            [['user_id'], 'exist', 'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id'],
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
            'user_id' => 'User ID',
            'filename' => 'Filename',
        ];
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getUrl(): string
    {
        return vsprintf('%s/%s', [
            AppParams::useAvatarStatsInk()
                ? 'https://avatar.stats.ink'
                : Yii::getAlias('@web/profile-images'),
            $this->filename,
        ]);
    }

    public function getAbsUrl(): string
    {
        return Url::to($this->url, true);
    }

    #[Override]
    public function afterDelete(): void
    {
        $this->mode = 'delete';
        static::getDb()->on(Connection::EVENT_COMMIT_TRANSACTION, $this->onCommit(...));
        parent::afterDelete();
    }

    public function onCommit(): void
    {
        // create/delete file on commit event
        switch ($this->mode) {
            case 'new':
                if ($this->imageResource !== null) {
                    $realPath = Yii::getAlias('@app/web/profile-images') . '/' . $this->filename;
                    FileHelper::createDirectory(dirname($realPath));
                    imagepng($this->imageResource, $realPath, 9, PNG_ALL_FILTERS);
                    $this->imageResource = null;
                }
                break;

            case 'delete':
                if (!TypeHelper::isBlank($this->filename)) {
                    $realPath = Yii::getAlias('@app/web/profile-images') . '/' . $this->filename;
                    // phpcs:ignore Generic.PHP.NoSilencedErrors -- another request may remove the file first, which is fine
                    @unlink($realPath);
                }
                break;
        }
    }
}
