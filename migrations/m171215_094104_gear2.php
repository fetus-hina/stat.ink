<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use yii\db\Expression;

final class m171215_094104_gear2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $data = $this->getUpdateData();
        $updateCase = new Expression(sprintf(
            '(CASE %s %s END)',
            $this->db->quoteColumnName('key'),
            implode(' ', array_map(
                fn (string $key, int $value): string => sprintf(
                    'WHEN %s THEN %s',
                    $this->db->quoteValue($key),
                    $value,
                ),
                array_keys($data),
                array_values($data),
            )),
        ));
        $this->update(
            'gear2',
            ['splatnet' => $updateCase],
            ['key' => array_keys($data)],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $data = $this->getUpdateData();
        $this->update(
            'gear2',
            ['splatnet' => null],
            ['key' => array_keys($data)],
        );

        return true;
    }

    /**
     * @return array<string, int>
     */
    public function getUpdateData(): array
    {
        return [
            'sage_polo' => 4003,
        ];
    }
}
