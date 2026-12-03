<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\kdWin;

use Override;
use Yii;
use yii\base\Widget;
use yii\bootstrap\BootstrapAsset;
use yii\helpers\Html;
use yii\i18n\Formatter;

use function array_map;
use function implode;
use function range;
use function sprintf;
use function vsprintf;

final class KDWinTable extends Widget
{
    /**
     * @var array<int, array<int, array{battle: int, win: int}>>
     */
    public array $data = [];
    public int $limit = 16;
    public Formatter $formatter;

    #[Override]
    public function init(): void
    {
        parent::init();

        if (!isset($this->formatter)) {
            $this->formatter = Yii::$app->formatter;
        }
    }

    #[Override]
    public function run(): string
    {
        BootstrapAsset::register($this->view);

        return implode('', [
            Html::beginTag('table', ['class' => 'table table-bordered table-condensed rule-table']),
            $this->renderHeader(),
            $this->renderBody(),
            Html::endTag('table'),
        ]);
    }

    public function renderHeader(): string
    {
        return sprintf(
            '<thead><tr>%s%s</tr></thead>',
            Html::tag('th', Html::encode(vsprintf('%s＼%s', [
                Yii::t('app-results', 'd'),
                Yii::t('app-results', 'k'),
            ]))),
            implode('', array_map(
                fn (int $k): string => Html::tag(
                    'th',
                    Html::encode(implode('', [
                        $this->formatter->asInteger($k),
                        $k === $this->limit ? '+' : '',
                    ])),
                    [
                        'class' => [
                            'text-center',
                            'kdcell',
                        ],
                    ],
                ),
                range(0, $this->limit),
            )),
        );
    }

    public function renderBody(): string
    {
        return sprintf(
            '<tbody>%s</tbody>',
            implode('', array_map(
                fn (int $d): string => sprintf(
                    '<tr>%s%s</tr>',
                    Html::tag(
                        'th',
                        Html::encode(implode('', [
                            $this->formatter->asInteger($d),
                            $d === $this->limit ? '+' : '',
                        ])),
                        [
                            'class' => [
                                'text-center',
                                'kdcell',
                            ],
                        ],
                    ),
                    implode('', array_map(
                        fn (int $k): string => KDWinCell::widget([
                            'battles' => (int)($this->data[$k][$d]['battle'] ?? 0),
                            'win' => (int)($this->data[$k][$d]['win'] ?? 0),
                            'formatter' => $this->formatter,
                        ]),
                        range(0, $this->limit),
                    )),
                ),
                range(0, $this->limit),
            )),
        );
    }
}
