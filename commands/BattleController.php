<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use app\components\helpers\TypeHelper;
use app\models\Battle;
use app\models\Slack;
use yii\console\Controller;
use yii\helpers\Console;

use function escapeshellarg;
use function printf;

final class BattleController extends Controller
{
    public function actionDelete(string $id): ?int
    {
        $battle = Battle::findOne(['id' => (int)$id]);
        if ($battle === null) {
            $this->stderr("Could not find specified battle \"{$id}\"\n", Console::FG_RED);
            return 1;
        }

        $battle->delete();

        return null;
    }

    public function actionTestSlack(string $id): ?int
    {
        $battle = Battle::findOne(['id' => (int)$id]);
        if ($battle === null) {
            $this->stderr("Could not find specified battle \"{$id}\"\n", Console::FG_RED);
            return 1;
        }

        $list = Slack::find()
            ->andWhere([
                'user_id' => $battle->user->id,
                'suspended' => false,
            ])
            ->orderBy('id')
            ->all();
        foreach ($list as $slack) {
            printf(
                "curl -v -H %s -X POST -d %s %s\n\n",
                escapeshellarg('Content-Type: application/json'),
                escapeshellarg(TypeHelper::string($slack->send($battle, false))),
                escapeshellarg($slack->webhook_url),
            );
        }

        return null;
    }
}
