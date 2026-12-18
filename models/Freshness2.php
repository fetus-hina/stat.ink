<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Freshness2JsonTrait;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "freshness2".
 *
 * @property int $id
 * @property string $name
 * @property string $color
 * @property string $range
 */
final class Freshness2 extends ActiveRecord
{
    use Freshness2JsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'freshness2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['name', 'color', 'range'], 'required'],
            [['range'], 'string'],
            [['name'], 'string', 'max' => 12],
            [['color'], 'string', 'max' => 8],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'color' => 'Color',
            'range' => 'Range',
        ];
    }
}
