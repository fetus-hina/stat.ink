<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "playstyle2".
 *
 * @property int $ns_mode_id
 * @property int $controller_mode_id
 *
 * @property ControllerMode2 $controllerMode
 * @property NsMode2 $nsMode
 */
final class Playstyle2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'playstyle2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['ns_mode_id', 'controller_mode_id'], 'required'],
            [['ns_mode_id', 'controller_mode_id'], 'default', 'value' => null],
            [['ns_mode_id', 'controller_mode_id'], 'integer'],
            [['ns_mode_id', 'controller_mode_id'], 'unique', 'targetAttribute' => ['ns_mode_id', 'controller_mode_id']],
            [['controller_mode_id'], 'exist', 'skipOnError' => true, 'targetClass' => ControllerMode2::class, 'targetAttribute' => ['controller_mode_id' => 'id']],
            [['ns_mode_id'], 'exist', 'skipOnError' => true, 'targetClass' => NsMode2::class, 'targetAttribute' => ['ns_mode_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'ns_mode_id' => 'Ns Mode ID',
            'controller_mode_id' => 'Controller Mode ID',
        ];
    }

    /**
     * @return ActiveQuery<ControllerMode2>
     */
    public function getControllerMode(): ActiveQuery
    {
        return $this->hasOne(ControllerMode2::class, ['id' => 'controller_mode_id']);
    }

    /**
     * @return ActiveQuery<NsMode2>
     */
    public function getNsMode(): ActiveQuery
    {
        return $this->hasOne(NsMode2::class, ['id' => 'ns_mode_id']);
    }
}
