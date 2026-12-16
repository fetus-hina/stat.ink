<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\BattleImageTypeTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle_image_type".
 *
 * @property int $id
 * @property string $name
 *
 * @property BattleImage2[] $battleImage2s
 * @property BattleImage[] $battleImages
 * @property Battle2[] $battles
 */
final class BattleImageType extends ActiveRecord
{
    use BattleImageTypeTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle_image_type';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'name'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['name'], 'string', 'max' => 16],
            [['name'], 'unique'],
            [['id'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<BattleImage2>
     */
    public function getBattleImage2s(): ActiveQuery
    {
        return $this->hasMany(BattleImage2::class, ['type_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getBattleImages(): ActiveQuery
    {
        return $this->hasMany(BattleImage::class, ['type_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['id' => 'battle_id'])->viaTable('battle_image2', ['type_id' => 'id']);
    }
}
