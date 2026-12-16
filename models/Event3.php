<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "event3".
 *
 * @property int $id
 * @property string $internal_id
 * @property string $name
 * @property string|null $desc
 * @property string|null $regulation
 *
 * @property Battle3[] $battle3s
 * @property EventSchedule3[] $eventSchedule3s
 */
final class Event3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'event3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['desc', 'regulation'], 'default', 'value' => null],
            [['internal_id', 'name'], 'required'],
            [['name', 'desc', 'regulation'], 'string'],
            [['internal_id'], 'string', 'max' => 128],
            [['internal_id'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'internal_id' => 'Internal ID',
            'name' => 'Name',
            'desc' => 'Desc',
            'regulation' => 'Regulation',
        ];
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['event_id' => 'id']);
    }

    /**
     * @return ActiveQuery<EventSchedule3>
     */
    public function getEventSchedule3s(): ActiveQuery
    {
        return $this->hasMany(EventSchedule3::class, ['event_id' => 'id']);
    }
}
