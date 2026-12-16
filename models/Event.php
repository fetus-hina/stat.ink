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
 * This is the model class for table "event".
 *
 * @property int $id
 * @property-read string $date
 * @property-write string|ExpressionInterface $date
 * @property string $name
 * @property string $icon
 */
final class Event extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'event';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['date', 'name', 'icon'], 'required'],
            [['date'], 'safe'],
            [['name'], 'string', 'max' => 64],
            [['icon'], 'string', 'max' => 32],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'date' => 'Date',
            'name' => 'Name',
            'icon' => 'Icon',
        ];
    }
}
