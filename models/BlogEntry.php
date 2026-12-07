<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Throwable;
use Yii;
use app\models\query\BlogEntryQuery;
use jp3cki\uuid\Uuid;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function is_string;

/**
 * This is the model class for table "blog_entry".
 *
 * @property int $id
 * @property string $uuid
 * @property string $url
 * @property string $title
 * @property string $at
 */
final class BlogEntry extends ActiveRecord
{
    #[Override]
    public static function find(): BlogEntryQuery
    {
        return new BlogEntryQuery(static::class);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'blog_entry';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['uuid', 'url', 'title', 'at'], 'required'],
            [['at'], 'safe'],
            [['url', 'title'], 'string', 'max' => 256],
            [['uuid'], 'string'],
            [['uuid'],
                function (string $attribute): void {
                    $value = ArrayHelper::getValue($this, $attribute);
                    if ($this->hasErrors($attribute) || !is_string($value)) {
                        return;
                    }
                    // error check and normalize
                    try {
                        Yii::configure($this, [$attribute => new Uuid($value)->__toString()]);
                    } catch (Throwable $e) {
                        $this->addError($attribute, 'invalid uuid given');
                        return;
                    }
                },
            ],
            [['uuid'], 'unique'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'uuid' => 'Uuid',
            'url' => 'Url',
            'title' => 'Title',
            'at' => 'At',
        ];
    }
}
