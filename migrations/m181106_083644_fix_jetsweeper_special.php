<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;

final class m181106_083644_fix_jetsweeper_special extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'weapon2',
            ['special_id' => $this->getSpecialId('missile')],
            ['key' => 'jetsweeper'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'weapon2',
            ['special_id' => $this->getSpecialId('jetpack')],
            ['key' => 'jetsweeper'],
        );

        return true;
    }

    private function getSpecialId(string $key): int
    {
        $query = (new Query())
            ->select(['id'])
            ->from('special2')
            ->where(['key' => $key])
            ->limit(1);

        $value = $query->scalar();
        if (TypeHelper::isBlank($value)) {
            throw new Exception("Unknown special: {$key}");
        }

        return (int)$value;
    }
}
