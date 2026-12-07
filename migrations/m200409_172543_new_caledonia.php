<?php

/**
 * @copyright Copyright (C) 2015-2020 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;
use yii\helpers\ArrayHelper;

// ニューカレドニア（フランス領）の国旗が出ない (flag-icon に fc がない) ので、
// フランスを登録の上、国をフランスに書き換える
final class m200409_172543_new_caledonia extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('country', [
            'key' => 'fr',
            'name' => 'France',
        ]);
        $cc = $this->getCountryIds();
        $this->update(
            'timezone_country',
            ['country_id' => $cc['fr']],
            ['timezone_id' => $this->getTimezoneId()],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $cc = $this->getCountryIds();
        $this->update(
            'timezone_country',
            ['country_id' => $cc['fc']],
            ['timezone_id' => $this->getTimezoneId()],
        );
        $this->delete('country', ['key' => 'fr']);

        return true;
    }

    private function getTimezoneId(): int
    {
        return $this->key2id('timezone', 'Pacific/Noumea', 'identifier');
    }

    /**
     * @return array<string, int>
     */
    private function getCountryIds(): array
    {
        return ArrayHelper::map(
            (new Query())
                ->select(['id', 'key'])
                ->from('country')
                ->where(['key' => ['fc', 'fr']])
                ->all(),
            static fn (array $row): string => TypeHelper::string($row['key']),
            static fn (array $row): int => TypeHelper::int($row['id']),
        );
    }
}
