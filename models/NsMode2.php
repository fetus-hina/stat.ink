<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\NsMode2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "ns_mode2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property ControllerMode2[] $controllerModes
 * @property Playstyle2[] $playstyle2s
 */
final class NsMode2 extends ActiveRecord
{
    use NsMode2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'ns_mode2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<ControllerMode2>
     */
    public function getControllerModes(): ActiveQuery
    {
        return $this->hasMany(ControllerMode2::class, ['id' => 'controller_mode_id'])->viaTable('playstyle2', ['ns_mode_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Playstyle2>
     */
    public function getPlaystyle2s(): ActiveQuery
    {
        return $this->hasMany(Playstyle2::class, ['ns_mode_id' => 'id']);
    }
}
