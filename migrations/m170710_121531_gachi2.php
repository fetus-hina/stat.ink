<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;

final class m170710_121531_gachi2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('lobby2', ['key', 'name'], [
            ['squad_2', 'Squad Battle (Twin)'],
            ['squad_3', 'Squad Battle (Tri)'],
            ['squad_4', 'Squad Battle (Quad)'],
        ]);

        $this->insert('mode2', [
            'key' => 'gachi',
            'name' => 'Ranked Battle',
        ]);

        $this->batchInsert('rule2', ['key', 'name', 'short_name'], [
            ['area', 'Splat Zones', 'SZ'],
            ['yagura', 'Tower Control', 'TC'],
            ['hoko', 'Rainmaker', 'RM'],
        ]);

        $modeId = $this->key2id('mode2', 'gachi');
        $this->batchInsert('mode_rule2', ['mode_id', 'rule_id'], array_map(
            static fn (mixed $ruleId): array => [$modeId, TypeHelper::int($ruleId)],
            (new Query())
                ->select('id')
                ->from('rule2')
                ->where(['key' => ['area', 'yagura', 'hoko']])
                ->column(),
        ));

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $rules = (new Query())
            ->select('id')
            ->from('rule2')
            ->where(['key' => ['area', 'yagura', 'hoko']])
            ->column();
        $this->delete('mode_rule2', ['rule_id' => $rules]);
        $this->delete('rule2', ['id' => $rules]);
        $this->delete('mode2', ['key' => 'gachi']);
        $this->delete('lobby2', ['key' => ['squad_2', 'squad_3', 'squad_4']]);

        return true;
    }
}
