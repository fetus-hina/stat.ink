<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "force_blackout2".
 *
 * @property string $splatnet_id
 * @property string|null $note
 */
final class ForceBlackout2 extends ActiveRecord
{
    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'force_blackout2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['splatnet_id'], 'required'],
            [['note'], 'string'],
            [['splatnet_id'], 'string', 'max' => 16],
            [['splatnet_id'], 'unique'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels()
    {
        return [
            'splatnet_id' => 'Splatnet ID',
            'note' => 'Note',
        ];
    }
}
