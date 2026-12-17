<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\IkalogVersionTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "ikalog_version".
 *
 * @property int $id
 * @property string $revision
 * @property string|null $summary
 * @property-read string $at
 * @property-write string|ExpressionInterface $at
 *
 * @property WinikalogVersion[] $winikalogVersions
 */
final class IkalogVersion extends ActiveRecord
{
    use IkalogVersionTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'ikalog_version';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['summary'], 'default', 'value' => null],
            [['revision', 'at'], 'required'],
            [['summary'], 'string'],
            [['at'], 'safe'],
            [['revision'], 'string', 'max' => 40],
            [['revision'], 'unique'],
        ];
    }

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
