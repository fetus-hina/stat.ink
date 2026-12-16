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

use function preg_quote;
use function sprintf;

/**
 * This is the model class for table "ikalog_version".
 *
 * @property int $id
 * @property string $revision
 * @property string|null $summary
 * @property string $at
 *
 * @property WinikalogVersion[] $winikalogVersions
 */
final class IkalogVersion extends ActiveRecord
{
    public static function findOneByRevision(string $rev): ?static
    {
        $regex = sprintf('^%s.+', preg_quote($rev, ''));
        return static::find()
            ->andWhere(['~*', '{{ikalog_version}}.[[revision]]', $regex])
            ->one();
    }

    #[Override]
    public static function tableName(): string
    {
        return 'ikalog_version';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['revision', 'at'], 'required'],
            [['summary'], 'string'],
            [['at'], 'safe'],
            [['revision'], 'string', 'max' => 40],
            [['revision'], 'unique'],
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
            'revision' => 'Revision',
            'summary' => 'Summary',
            'at' => 'At',
        ];
    }

    /**
     * @return ActiveQuery<WinikalogVersion>
     */
    public function getWinikalogVersions(): ActiveQuery
    {
        return $this->hasMany(WinikalogVersion::class, ['revision_id' => 'id']);
    }
}
