<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\JsonObjectBehavior;
use app\models\traits\Battle2SplatnetTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle2_splatnet".
 *
 * @property int $id
 * @property array<mixed> $json
 *
 * @property Battle2 $id0
 */
final class Battle2Splatnet extends ActiveRecord
{
    use Battle2SplatnetTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle2_splatnet';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => JsonObjectBehavior::class,
                'attributes' => ['json'],
            ],
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'json'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['json'], 'safe'],
            [['id'], 'unique'],
            [['id'], 'exist', 'skipOnError' => true, 'targetClass' => Battle2::class, 'targetAttribute' => ['id' => 'id']],
            ...$this->jsonRules(),
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'json' => 'Json',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getId0(): ActiveQuery
    {
        return $this->hasOne(Battle2::class, ['id' => 'id']);
    }
}
