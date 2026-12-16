<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "knockout".
 *
 * @property int $map_id
 * @property int $rule_id
 * @property int $battles
 * @property int $knockouts
 *
 * @property Map $map
 * @property Rule $rule
 */
final class Knockout extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'knockout';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['map_id', 'rule_id', 'battles', 'knockouts'], 'required'],
            [['map_id', 'rule_id', 'battles', 'knockouts'], 'default', 'value' => null],
            [['map_id', 'rule_id', 'battles', 'knockouts'], 'integer'],
            [['map_id', 'rule_id'], 'unique', 'targetAttribute' => ['map_id', 'rule_id']],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => Map::class, 'targetAttribute' => ['map_id' => 'id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule::class, 'targetAttribute' => ['rule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'map_id' => 'Map ID',
            'rule_id' => 'Rule ID',
            'battles' => 'Battles',
            'knockouts' => 'Knockouts',
        ];
    }

    /**
     * @return ActiveQuery<Map>
     */
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(Map::class, ['id' => 'map_id']);
    }

    /**
     * @return ActiveQuery<Rule>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule::class, ['id' => 'rule_id']);
    }
}
