<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\helpers\TypeHelper;
use yii\db\ActiveRecord;

use function base64_decode;
use function base64_encode;
use function gzdecode;
use function gzencode;
use function str_starts_with;
use function strlen;
use function substr;

use const FORCE_GZIP;

/**
 * This is the model class for table "battle_events".
 *
 * @property int $id
 * @property string $events
 */
final class BattleEvents extends ActiveRecord
{
    #[Override]
    public function init(): void
    {
        parent::init();

        $this->on(self::EVENT_AFTER_FIND, $this->decodeEvents(...));
        $this->on(self::EVENT_BEFORE_INSERT, $this->encodeEvents(...));
        $this->on(self::EVENT_BEFORE_UPDATE, $this->encodeEvents(...));
    }

    #[Override]
    public static function tableName(): string
    {
        return 'battle_events';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'events'], 'required'],
            [['id'], 'integer'],
            [['events'], 'string'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'events' => 'Events',
        ];
    }

    public function encodeEvents(): void
    {
        if (!str_starts_with($this->events, '[{')) {
            return;
        }
        $compressed = gzencode($this->events, 9, FORCE_GZIP);
        if ($compressed === false) {
            return;
        }

        $encoded = 'gz' . base64_encode($compressed);
        if (strlen($this->events) > strlen($encoded)) {
            $this->events = $encoded;
        }
    }

    public function decodeEvents(): void
    {
        if (str_starts_with($this->events, 'gz')) {
            $binary = TypeHelper::string(base64_decode(substr($this->events, 2), true));
            $this->events = TypeHelper::string(gzdecode($binary));
        }
    }
}
