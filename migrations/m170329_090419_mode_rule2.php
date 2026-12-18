<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;
use yii\helpers\ArrayHelper;

final class m170329_090419_mode_rule2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('mode_rule2', [
            'mode_id' => $this->pkRef('mode2'),
            'rule_id' => $this->pkRef('rule2'),
            'PRIMARY KEY([[mode_id]], [[rule_id]])',
        ]);
        $m = $this->getModes();
        $r = $this->getRules();
        $this->insert('mode_rule2', [
            'mode_id' => $m['regular'],
            'rule_id' => $r['nawabari'],
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('mode_rule2');

        return true;
    }

    /**
     * @return array<string, int>
     */
    protected function getModes(): array
    {
        return ArrayHelper::map(
            ((new Query())->select(['key', 'id'])->from('mode2')->all()),
            static fn (array $row): string => TypeHelper::string($row['key']),
            static fn (array $row): int => TypeHelper::int($row['id']),
        );
    }

    /**
     * @return array<string, int>
     */
    protected function getRules(): array
    {
        return ArrayHelper::map(
            ((new Query())->select(['key', 'id'])->from('rule2')->all()),
            static fn (array $row): string => TypeHelper::string($row['key']),
            static fn (array $row): int => TypeHelper::int($row['id']),
        );
    }
}
