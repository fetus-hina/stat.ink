<?php

/**
 * @copyright Copyright (C) 2015-2023 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\Weapon3Migration;

final class m231127_134718_jimuwiper_hue extends Migration
{
    use Weapon3Migration;

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->upWeapon3(
            key: 'jimuwiper_hue',
            name: 'Splatana Stamper Nouveau',
            type: 'wiper',
            sub: 'poisonmist',
            special: 'kanitank',
            main: 'jimuwiper',
            salmon: false,
            aliases: ['8001'],
            xGroup: 'E+',
            releaseAt: '2023-12-01T00:00:00+00:00',
        );

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->downWeapon3('jimuwiper_hue', salmon: false);

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%mainweapon3}}',
            '{{%weapon3}}',
            '{{%weapon3_alias}}',
            '{{%salmon_weapon3}}',
            '{{%salmon_weapon3_alias}}',
        ];
    }
}
