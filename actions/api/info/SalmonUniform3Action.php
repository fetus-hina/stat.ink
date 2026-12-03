<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\info;

use Yii;
use app\models\Language;
use app\models\SalmonUniform3;
use yii\base\Action;
use yii\helpers\ArrayHelper;

use function strnatcasecmp;

use const SORT_ASC;

final class SalmonUniform3Action extends Action
{
    public function run(): string
    {
        return $this->controller->render('salmon-uniform3', [
            'uniforms' => SalmonUniform3::find()
                ->with(['salmonUniform3Aliases'])
                ->orderBy(['rank' => SORT_ASC])
                ->all(),
            'langs' => $this->getLangs(),
        ]);
    }

    /**
     * @return Language[]
     */
    private function getLangs(): array
    {
        $sysLang = Yii::$app->language;
        return ArrayHelper::sort(
            Language::find()->standard()->all(),
            static fn (Language $a, Language $b): int => ($a->lang === $sysLang ? -1 : 0)
                ?: ($b->lang === $sysLang ? 1 : 0)
                ?: strnatcasecmp($a->name, $b->name),
        );
    }
}
