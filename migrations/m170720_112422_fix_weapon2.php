<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use yii\db\Query;
use yii\helpers\ArrayHelper;

final class m170720_112422_fix_weapon2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->fix('manueuver', 'quickbomb', 'missile');
        $this->fix('sshooter', null, 'chakuchi');
        $this->fix('splatroller', 'curlingbomb', null);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->fix('manueuver', 'curlingbomb', 'jetpack');
        $this->fix('sshooter', null, 'missile');
        $this->fix('splatroller', 'kyubanbomb', null);

        return true;
    }

    private function fix(
        string $weapon,
        ?string $sub = null,
        ?string $special = null,
    ): void {
        $update = [
            'subweapon_id' => $this->findId('subweapon2', $sub),
            'special_id' => $this->findId('special2', $special),
        ];
        ArrayHelper::removeValue($update, null);
        if ($update === []) {
            throw new Exception('No update field');
        }
        $this->update('weapon2', $update, ['key' => $weapon]);
    }

    private function findId(string $table, ?string $key): ?int
    {
        if ($key === null) {
            return null;
        }
        $id = (new Query())
            ->select('id')
            ->from($table)
            ->where(['key' => $key])
            ->limit(1)
            ->scalar();
        if ($id === false) {
            throw new Exception('Unknown ' . $table . ' ' . $key);
        }
        return (int)$id;
    }
}
