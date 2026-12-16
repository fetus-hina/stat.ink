<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_player_boss_kill2".
 *
 * @property int $player_id
 * @property int $boss_id
 * @property int $count
 *
 * @property SalmonBoss2 $boss
 * @property SalmonPlayer2 $player
 */
final class SalmonPlayerBossKill2 extends ActiveRecord
{
    use openapi\Util;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_player_boss_kill2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['player_id', 'boss_id', 'count'], 'required'],
            [['player_id', 'boss_id', 'count'], 'default', 'value' => null],
            [['player_id', 'boss_id', 'count'], 'integer'],
            [['player_id', 'boss_id'], 'unique', 'targetAttribute' => ['player_id', 'boss_id']],
            [['boss_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonBoss2::class,
                'targetAttribute' => ['boss_id' => 'id'],
            ],
            [['player_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonPlayer2::class,
                'targetAttribute' => ['player_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'player_id' => 'Player ID',
            'boss_id' => 'Boss ID',
            'count' => 'Count',
        ];
    }

    /**
     * @return ActiveQuery<SalmonBoss2>
     */
    public function getBoss(): ActiveQuery
    {
        return $this->hasOne(SalmonBoss2::class, ['id' => 'boss_id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayer2>
     */
    public function getPlayer(): ActiveQuery
    {
        return $this->hasOne(SalmonPlayer2::class, ['id' => 'player_id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'boss' => $this->boss->toJsonArray(),
            'count' => (int)$this->count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'boss' => static::oapiRef(SalmonBoss2::class),
                'count' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'description' => Yii::t('app-apidoc2', 'Number of kills the boss salmonid'),
                ],
            ],
            'example' => static::openapiExample(),
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            SalmonBoss2::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openapiExample(): array
    {
        return [
            'boss' => SalmonBoss2::openapiExample(),
            'count' => 42,
        ];
    }
}
