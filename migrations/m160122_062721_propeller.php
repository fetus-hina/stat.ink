<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\DeathReasonType;
use yii\db\Migration;

final class m160122_062721_propeller extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('death_reason_type', [
            'key' => 'gadget',
            'name' => 'Gadget',
        ]);

        $this->insert('death_reason', [
            'type_id' => TypeHelper::instanceOf(DeathReasonType::findOne(['key' => 'gadget']), DeathReasonType::class)->id,
            'key' => 'propeller',
            'name' => 'Ink from a propeller',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('death_reason', ['key' => 'propeller']);
        $this->delete('death_reason_type', ['key' => 'gadget']);

        return true;
    }
}
