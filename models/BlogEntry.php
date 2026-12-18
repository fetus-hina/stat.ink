<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\BlogEntryQuery;
use app\models\traits\BlogEntryTrait;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "blog_entry".
 *
 * @property int $id
 * @property string $uuid
 * @property string $url
 * @property string $title
 * @property-read string $at
 * @property-write string|ExpressionInterface $at
 */
final class BlogEntry extends ActiveRecord
{
    use BlogEntryTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'blog_entry';
    }

    #[Override]
    public function rules(): array
    {
        return [
            ...$this->uuidRules(),
            [['uuid', 'url', 'title', 'at'], 'required'],
            [['at'], 'safe'],
            [['uuid'], 'string', 'max' => 36],
            [['url', 'title'], 'string', 'max' => 256],
            [['uuid'], 'unique'],
        ];
    }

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

    #[Override]
    public static function find(): BlogEntryQuery
    {
        return new BlogEntryQuery(self::class);
    }
}
