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
    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'knockout';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['map_id', 'rule_id', 'battles', 'knockouts'], 'required'],
            [['map_id', 'rule_id', 'battles', 'knockouts'], 'integer'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels()
    {
        return [
            'map_id' => 'Map ID',
            'rule_id' => 'Rule ID',
            'battles' => 'Battles',
            'knockouts' => 'Knockouts',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getMap()
    {
        return $this->hasOne(Map::class, ['id' => 'map_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getRule()
    {
        return $this->hasOne(Rule::class, ['id' => 'rule_id']);
    }
}
