<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Closure;
use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\i18n\Formatter;
use app\models\Salmon2;
use app\models\SalmonPlayer2;
use app\models\SalmonPlayerSpecialUse2;
use yii\base\Widget;
use yii\bootstrap\BootstrapAsset;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

use function array_map;
use function implode;
use function sprintf;

/**
 * @phpstan-type RowInfo array{label: string, attribute?: string, value?: (Closure(SalmonPlayer2, self): mixed), format?: string}
 */
final class SalmonPlayers extends Widget
{
    public \yii\i18n\Formatter $formatter;
    public Salmon2 $work;
    /**
     * @var SalmonPlayer2[]
     */
    public array $players = [];

    #[Override]
    public function init(): void
    {
        parent::init();

        if (!isset($this->formatter)) {
            $this->formatter = Yii::createObject([
                'class' => Formatter::class,
                'nullDisplay' => '-',
            ]);
        }
    }

    #[Override]
    public function run(): string
    {
        BootstrapAsset::register($this->view);

        $id = "#{$this->id}";
        $this->view->registerCss(sprintf(
            '%s@media(max-width:30em){%s}',
            Html::renderCss([
                "{$id}" => [
                    'table-layout' => 'fixed',
                    'width' => 'calc(100% - 1px)',
                ],
                "{$id} th" => [
                    'width' => 'calc((100% - 15em) / 4)',
                ],
                "{$id} th:first-child" => [
                    'width' => '15em',
                ],
            ]),
            // min-display
            Html::renderCss([
                "{$id}" => [
                    'table-layout' => 'auto',
                ],
                "{$id} th" => [
                    'width' => 'auto',
                ],
                "{$id} th:first-child" => [
                    'width' => 'auto',
                ],
            ]),
        ));

        return Html::tag(
            'div',
            Html::tag(
                'table',
                $this->renderHeader() . $this->renderBody(),
                [
                    'id' => $this->id,
                    'class' => 'table table-striped table-bordered',
                ],
            ),
            [
                'class' => 'table-responsive',
            ],
        );
    }

    protected function renderHeader(): string
    {
        return Html::tag('thead', Html::tag(
            'tr',
            Html::tag('th', '') . implode('', array_map(
                fn (SalmonPlayer2 $player): string => Html::tag('th', PlayerName2Widget::widget([
                    'player' => $player,
                    'user' => $this->work->user,
                    'nameOnly' => false,
                ])),
                $this->players,
            )),
        ));
    }

    protected function renderBody(): string
    {
        $data = [
            [
                'label' => Yii::t('app-salmon2', 'Wave {waveNumber}', ['waveNumber' => 1]),
                'format' => 'text',
                'value' => static function (SalmonPlayer2 $player, self $widget): string {
                    $weapons = $player->weapons;
                    return Yii::t('app-weapon2', $weapons[0]->weapon->name ?? '?');
                },
            ],
            [
                'label' => Yii::t('app-salmon2', 'Wave {waveNumber}', ['waveNumber' => 2]),
                'format' => 'text',
                'value' => static function (SalmonPlayer2 $player, self $widget): string {
                    $weapons = $player->weapons;
                    return Yii::t('app-weapon2', $weapons[1]->weapon->name ?? '?');
                },
            ],
            [
                'label' => Yii::t('app-salmon2', 'Wave {waveNumber}', ['waveNumber' => 3]),
                'format' => 'text',
                'value' => static function (SalmonPlayer2 $player, self $widget): string {
                    $weapons = $player->weapons;
                    return Yii::t('app-weapon2', $weapons[2]->weapon->name ?? '?');
                },
            ],
            [
                'label' => Yii::t('app', 'Special'),
                'format' => 'text',
                'value' => static fn (SalmonPlayer2 $player, self $widget): string => Yii::t('app-special2', $player->special->name ?? '?'),
            ],
            [
                'label' => Yii::t('app-salmon2', 'Special Use'),
                'format' => 'text',
                'value' => fn (SalmonPlayer2 $player, self $widget): string => implode(' - ', array_map(
                    fn (SalmonPlayerSpecialUse2 $use): string => $this->formatter->asInteger($use->count),
                    $player->specialUses,
                )),
            ],
            [
                'label' => Yii::t('app-salmon2', 'Rescues'),
                'attribute' => 'rescue',
                'format' => 'integer',
            ],
            [
                'label' => Yii::t('app-salmon2', 'Deaths'),
                'attribute' => 'death',
                'format' => 'integer',
            ],
            [
                'label' => Yii::t('app-salmon2', 'Golden Eggs'),
                'attribute' => 'golden_egg_delivered',
                'format' => 'integer',
            ],
            [
                'label' => Yii::t('app-salmon2', 'Power Eggs'),
                'attribute' => 'power_egg_collected',
                'format' => 'integer',
            ],
        ];
        return Html::tag('tbody', implode('', array_map(
            $this->renderRow(...),
            $data,
        )));
    }

    /**
     * @param RowInfo $rowInfo
     */
    protected function renderRow(array $rowInfo): string
    {
        return Html::tag('tr', implode('', [
            $this->renderRowHeader($rowInfo),
            implode('', array_map(
                fn (SalmonPlayer2 $player): string => $this->renderCellData($rowInfo, $player),
                $this->players,
            )),
        ]));
    }

    /**
     * @param RowInfo $rowInfo
     */
    protected function renderRowHeader(array $rowInfo): string
    {
        return Html::tag(
            'th',
            $this->formatter->asText($rowInfo['label']),
            ['scope' => 'row'],
        );
    }

    /**
     * @param RowInfo $rowInfo
     */
    protected function renderCellData(array $rowInfo, SalmonPlayer2 $player): string
    {
        return Html::tag(
            'td',
            TypeHelper::stringOrEmpty(
                $this->formatter->format(
                    $this->renderCellValue($rowInfo, $player),
                    $rowInfo['format'] ?? 'text',
                ),
            ),
        );
    }

    /**
     * @param RowInfo $rowInfo
     */
    protected function renderCellValue(array $rowInfo, SalmonPlayer2 $player): mixed
    {
        if (isset($rowInfo['value'])) {
            return $rowInfo['value']($player, $this);
        }

        return isset($rowInfo['attribute'])
            ? ArrayHelper::getValue($player, $rowInfo['attribute'])
            : null;
    }
}
