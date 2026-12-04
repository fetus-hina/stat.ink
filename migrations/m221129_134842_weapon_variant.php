<?php

/**
 * @copyright Copyright (C) 2015-2022 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\Weapon3Migration;

final class m221129_134842_weapon_variant extends Migration
{
    use Weapon3Migration;

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->upWeapon3(
            key: 'prime_collabo',
            name: 'Forge Splattershot Pro',
            type: 'shooter',
            sub: 'kyubanbomb',
            special: 'nicedama',
            main: 'prime',
            salmon: false,
            aliases: ['71'],
        );

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->downWeapon3('prime_collabo', salmon: false);

        return true;
    }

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
