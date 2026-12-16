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

/**
 * This is the model class for table "winikalog_version".
 *
 * @property int $id
 * @property int|null $revision_id
 * @property string $build_at
 *
 * @property IkalogVersion|null $revision
 */
final class WinikalogVersion extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'winikalog_version';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['revision_id'], 'integer'],
            [['build_at'], 'required'],
            [['build_at'], 'safe'],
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
            'revision_id' => 'Revision ID',
            'build_at' => 'Build At',
        ];
    }

    /**
     * @return ActiveQuery<IkalogVersion>
     */
    public function getRevision(): ActiveQuery
    {
        return $this->hasOne(IkalogVersion::class, ['id' => 'revision_id']);
    }
}
