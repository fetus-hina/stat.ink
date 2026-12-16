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
 * This is the model class for table "battle_image_type".
 *
 * @property int $id
 * @property string $name
 *
 * @property BattleImage[] $battleImages
 */
final class BattleImageType extends ActiveRecord
{
    public const int ID_JUDGE = 1;
    public const int ID_RESULT = 2;
    public const int ID_GEAR = 3;

    #[Override]
    public static function tableName(): string
    {
        return 'battle_image_type';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'name'], 'required'],
            [['id'], 'integer'],
            [['name'], 'string', 'max' => 16],
            [['name'], 'unique'],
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
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getBattleImages(): ActiveQuery
    {
        return $this->hasMany(BattleImage::class, ['type_id' => 'id']);
    }
}
