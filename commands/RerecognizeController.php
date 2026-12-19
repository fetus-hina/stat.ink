<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\BattleRerecognizeForm;
use yii\base\InvalidArgumentException;
use yii\console\Controller;
use yii\helpers\Json;

use function feof;
use function fgets;
use function fopen;
use function fwrite;
use function is_array;
use function trim;

use const STDERR;

final class RerecognizeController extends Controller
{
    #[Override]
    public $defaultAction = 'update';

    public function actionUpdate(string $filename): ?int
    {
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- a file that cannot be opened warns; the result tells it
        if (($fh = @fopen($filename, 'rt')) === false) {
            fwrite(STDERR, "Could not open $filename\n");
            return 1;
        }

        $lineNo = 0;
        while (!feof($fh)) {
            $line = fgets($fh);
            if ($line === false) {
                break;
            }

            $line = trim($line);
            ++$lineNo;
            if ($line === '') {
                continue;
            }
            try {
                $data = Json::decode($line);
            } catch (InvalidArgumentException $e) {
                fwrite(STDERR, "line {$lineNo}: " . $e->getMessage() . "\n");
                continue;
            }

            if (!is_array($data)) {
                fwrite(STDERR, "line {$lineNo}: not a JSON object\n");
                continue;
            }

            $transaction = Yii::$app->db->beginTransaction();
            $form = new BattleRerecognizeForm();
            $form->setAttributes(TypeHelper::stringKeyed($data));
            if (!$form->validate() || !$form->save()) {
                fwrite(STDERR, "line {$lineNo}:\n");
                foreach ($form->getFirstErrors() as $k => $v) {
                    fwrite(STDERR, "  {$k}: {$v}\n");
                }
                $transaction->rollBack();
                continue;
            } else {
                $transaction->commit();
            }
        }

        return null;
    }
}
