<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "ikalog_requirement".
 *
 * @property int $id
 * @property string $from
 * @property string $version_date
 */
final class IkalogRequirement extends ActiveRecord
{
    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'ikalog_requirement';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['from', 'version_date'], 'required'],
            [['from'], 'safe'],
            [['version_date'], 'string', 'max' => 64],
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
            'from' => 'From',
            'version_date' => 'Version Date',
        ];
    }
}
