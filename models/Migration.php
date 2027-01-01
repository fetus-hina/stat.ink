<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "migration".
 *
 * @property string $version
 * @property int|null $apply_time
 */
final class Migration extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'migration';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['apply_time'], 'default', 'value' => null],
            [['version'], 'required'],
            [['apply_time'], 'default', 'value' => null],
            [['apply_time'], 'integer'],
            [['version'], 'string', 'max' => 180],
            [['version'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'version' => 'Version',
            'apply_time' => 'Apply Time',
        ];
    }
}
