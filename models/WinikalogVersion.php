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
    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'winikalog_version';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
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
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'revision_id' => 'Revision ID',
            'build_at' => 'Build At',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getRevision()
    {
        return $this->hasOne(IkalogVersion::class, ['id' => 'revision_id']);
    }
}
