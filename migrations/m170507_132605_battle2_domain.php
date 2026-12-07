<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170507_132605_battle2_domain extends Migration
{
    #[Override]
    public function up()
    {
        $this->execute('ALTER DOMAIN {{rgb}} DROP NOT NULL');
        $this->execute('ALTER DOMAIN {{hue}} DROP NOT NULL');
        $this->execute('ALTER DOMAIN {{httpurl}} DROP NOT NULL');

        return true;
    }

    #[Override]
    public function down()
    {
        $this->execute('ALTER DOMAIN {{rgb}} SET NOT NULL');
        $this->execute('ALTER DOMAIN {{hue}} SET NOT NULL');
        $this->execute('ALTER DOMAIN {{httpurl}} SET NOT NULL');

        return true;
    }
}
