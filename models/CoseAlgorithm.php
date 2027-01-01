<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "cose_algorithm".
 *
 * @property int $id
 * @property string $name
 * @property string $description
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property UserPasskey[] $userPasskeys
 */
final class CoseAlgorithm extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'cose_algorithm';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'name', 'description', 'created_at', 'updated_at'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['name', 'description'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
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
            'description' => 'Description',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * @return ActiveQuery<UserPasskey>
     */
    public function getUserPasskeys(): ActiveQuery
    {
        return $this->hasMany(UserPasskey::class, ['algorithm_id' => 'id']);
    }
}
