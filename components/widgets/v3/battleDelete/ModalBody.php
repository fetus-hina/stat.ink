<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\v3\battleDelete;

use LogicException;
use Override;
use Yii;
use app\models\Battle3;
use app\models\Salmon3;
use yii\base\Widget;
use yii\helpers\Html;

use function implode;

final class ModalBody extends Widget
{
    public Battle3|Salmon3|null $model = null;

    #[Override]
    public function run(): string
    {
        if ($this->model === null) {
            throw new LogicException();
        }

        return Html::tag(
            'div',
            implode('', [
                Html::tag('p', Html::encode(Yii::t('app-battle', 'You can delete this battle.'))),
                Html::tag(
                    'ul',
                    implode('', $this->getMessages()),
                    ['class' => 'mb-3'],
                ),
            ]),
            ['class' => 'modal-body'],
        );
    }

    /**
     * @return string[]
     */
    private function getMessages(): array
    {
        return [
            Html::tag(
                'li',
                Html::encode(Yii::t('app-battle', 'If you delete this battle, it will be gone forever.')),
                ['class' => 'mb-2'],
            ),
            Html::tag(
                'li',
                implode('<br>', [
                    Html::tag(
                        'strong',
                        Html::encode(Yii::t('app-battle', 'Please do not use this feature to destroy evidence.')),
                        ['class' => 'text-danger'],
                    ),
                    Html::encode(
                        Yii::t('app-battle', 'This option is provided for deleting an incorrectly-reported battle.'),
                    ),
                ]),
                ['class' => 'mb-2'],
            ),
            Html::tag(
                'li',
                Html::encode(Yii::t('app-battle', 'If you misuse this feature, you will be banned.')),
                ['class' => 'mb-2'],
            ),
        ];
    }
}
