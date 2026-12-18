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

final class m171219_131548_mode_rule_asari extends Migration
{
    #[Override]
    public function safeUp()
    {
        $modes = $this->getModes();
        $rules = $this->getRules();

        $this->batchInsert('mode_rule2', ['mode_id', 'rule_id'], [
            [$modes['gachi'], $rules['asari']],
            [$modes['private'], $rules['asari']],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $rules = $this->getRules();
        $this->delete('mode_rule2', ['rule_id' => $rules['asari']]);

        return true;
    }

    /**
     * @return array<string, int>
     */
    private function getModes(): array
    {
        return ArrayHelper::map(
            (new Query())->select(['key', 'id'])->from('mode2')->all(),
            static fn (array $row): string => TypeHelper::string($row['key']),
            static fn (array $row): int => TypeHelper::int($row['id']),
        );
    }

    /**
     * @return array<string, int>
     */
    private function getRules(): array
    {
        return ArrayHelper::map(
            (new Query())->select(['key', 'id'])->from('rule2')->all(),
            static fn (array $row): string => TypeHelper::string($row['key']),
            static fn (array $row): int => TypeHelper::int($row['id']),
        );
    }
}
