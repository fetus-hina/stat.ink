<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use Yii;
use app\models\Salmon2;
use yii\console\Controller;
use yii\helpers\Console;

final class Salmon2Controller extends Controller
{
    public function actionDelete(int $id): int
    {
        $transaction = Yii::$app->db->beginTransaction();
        $salmon = Salmon2::findOne(['id' => $id]);
        if ($salmon === null) {
            $this->stderr("Could not find specified results \"{$id}\"\n", Console::FG_RED);
            return 1;
        }
        $salmon->delete();
        $transaction->commit();
        $this->stderr("updated.\n");
        return 0;
    }
}
