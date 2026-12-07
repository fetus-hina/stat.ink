<?php

/**
 * @copyright Copyright (C) 2015-2020 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;

final class m200220_100511_iceland_time extends Migration
{
    private const string ICELAND_TLD = 'is';
    private const string ICELAND_TZ = 'Atlantic/Reykjavik';

    #[Override]
    public function safeUp()
    {
        $uktz = $this->getUKTimeZone();
        $this->insert('country', [
            'key' => static::ICELAND_TLD,
            'name' => 'Iceland',
        ]);
        $this->insert('timezone', [
            'identifier' => static::ICELAND_TZ,
            'name' => 'Iceland',
            'order' => $this->createTimezoneOrderNear(TypeHelper::int($uktz->order)),
            'region_id' => $uktz->region_id,
            'group_id' => $uktz->group_id,
        ]);
        $this->insert('timezone_country', [
            'timezone_id' => $this->getIcelandicTZID(),
            'country_id' => $this->getIcelandID(),
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $country = $this->getIcelandID();
        $timezone = $this->getIcelandicTZID();

        $this->delete('timezone_country', [
            'timezone_id' => $timezone,
            'country_id' => $country,
        ]);
        $this->delete('timezone', ['id' => $timezone]);
        $this->delete('country', ['id' => $country]);

        return true;
    }

    private function getIcelandicTZID(): int
    {
        return $this->key2id('timezone', static::ICELAND_TZ, 'identifier');
    }

    private function getIcelandID(): int
    {
        return $this->key2id('country', static::ICELAND_TLD, 'key');
    }

    private function getUKTimeZone(): stdClass
    {
        $row = (new Query())
            ->select('*')
            ->from('timezone')
            ->andWhere(['timezone.identifier' => 'Europe/London'])
            ->limit(1)
            ->one();

        return is_array($row)
            ? (object)$row
            : throw new RuntimeException('Could not find the timezone Europe/London');
    }

    private function createTimezoneOrderNear(int $refId): int
    {
        $exists = array_map(
            static fn ($row): int => TypeHelper::int($row),
            (new Query())
                ->select('order')
                ->from('timezone')
                ->orderBy(['order' => SORT_ASC])
                ->column(),
        );

        for ($v = $refId + 1;; ++$v) {
            if (!in_array($v, $exists, true)) {
                return $v;
            }
        }
    }
}
