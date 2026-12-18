<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "ikalog_requirement".
 *
 * @property int $id
 * @property-read string $from
 * @property-write string|ExpressionInterface $from
 * @property string $version_date
 */
final class IkalogRequirement extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'ikalog_requirement';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['from', 'version_date'], 'required'],
            [['from'], 'safe'],
            [['version_date'], 'string', 'max' => 64],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'from' => 'From',
            'version_date' => 'Version Date',
        ];
    }
}
