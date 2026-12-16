<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\BattleEditHistoryTrait;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "battle_edit_history".
 *
 * @property int $id
 * @property int $battle_id
 * @property string $diff
 * @property-read string|null $at
 * @property-write string|ExpressionInterface|null $at
 */
final class BattleEditHistory extends ActiveRecord
{
    use BattleEditHistoryTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle_edit_history';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['at'], 'default', 'value' => null],
            [['battle_id', 'diff'], 'required'],
            [['battle_id'], 'default', 'value' => null],
            [['battle_id'], 'integer'],
            [['diff'], 'string'],
            [['at'], 'safe'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'battle_id' => 'Battle ID',
            'diff' => 'Diff',
            'at' => 'At',
        ];
    }
}
