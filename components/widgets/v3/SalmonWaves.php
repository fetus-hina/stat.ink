<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\v3;

use Override;
use Yii;
use app\assets\SalmonWavesAsset;
use app\components\i18n\Formatter;
use app\components\widgets\Icon;
use app\components\widgets\Label;
use app\components\widgets\v3\salmonWaves\WaveData;
use app\models\Salmon3;
use app\models\SalmonSpecialUse3;
use app\models\SalmonWaterLevel2;
use app\models\SalmonWave3;
use yii\base\Widget;
use yii\bootstrap\BootstrapAsset;
use yii\bootstrap\Progress;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\i18n\Formatter as BaseFormatter;
use yii\web\View;

use function array_filter;
use function array_map;
use function count;
use function implode;
use function min;
use function range;
use function sprintf;
use function str_repeat;
use function vsprintf;

final class SalmonWaves extends Widget
{
    public Salmon3 $job;

    public ?SalmonWave3 $wave1 = null;
    public ?SalmonWave3 $wave2 = null;
    public ?SalmonWave3 $wave3 = null;
    public ?SalmonWave3 $wave4 = null;
    public ?SalmonWave3 $wave5 = null;
    public ?SalmonWave3 $extra = null;

    public BaseFormatter $formatter;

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

        $view = $this->view;
        if ($view instanceof View) {
            BootstrapAsset::register($view);
            SalmonWavesAsset::register($view);
        }
    }

    #[Override]
    public function run(): string
    {
        $isEggstraWork = $this->job->is_eggstra_work;

        return Html::tag(
            'div',
            Html::tag(
                'table',
                implode('', [
                    $this->renderHeader($isEggstraWork),
                    $this->renderBody($isEggstraWork),
                ]),
                [
                    'class' => [
                        'salmon-v3-waves',
                        'table',
                        'table-bordered',
                        'table-striped',
                    ],
                ],
            ),
            [
                'class' => 'table-responsive',
            ],
        );
    }

    private function renderHeader(bool $isEggstraWork): string
    {
        return $isEggstraWork ? $this->renderEggstraHeader() : $this->renderNormalHeader();
    }

    private function renderEggstraHeader(): string
    {
        return Html::tag(
            'thead',
            Html::tag(
                'tr',
                implode('', [
                    Html::tag('th', ''),
                    $this->renderWaveTH(1, $this->wave1?->tide),
                    $this->renderWaveTH(2, $this->wave2?->tide),
                    $this->renderWaveTH(3, $this->wave3?->tide),
                    $this->renderWaveTH(4, $this->wave4?->tide),
                    $this->renderWaveTH(5, $this->wave5?->tide),
                ]),
            ),
        );
    }

    private function renderNormalHeader(): string
    {
        return Html::tag(
            'thead',
            Html::tag(
                'tr',
                implode('', [
                    Html::tag('th', ''),
                    $this->renderWaveTH(1, $this->wave1?->tide),
                    $this->renderWaveTH(2, $this->wave2?->tide),
                    $this->renderWaveTH(3, $this->wave3?->tide),
                    $this->renderWaveTH(0, $this->extra?->tide),
                    Html::tag(
                        'th',
                        Html::encode(Yii::t('app', 'Total')),
                        ['class' => 'text-center'],
                    ),
                ]),
            ),
        );
    }

    /**
     * @param int<0, 5> $waveNumber 1-5, 0 for extra wave
     */
    private function renderWaveTH(int $waveNumber, ?SalmonWaterLevel2 $tide): string
    {
        return Html::tag(
            'th',
            implode('', [
                Icon::s3SalmonTide($tide),
                Html::encode(
                    match ($waveNumber) {
                        0 => Yii::t('app-salmon3', 'XTRAWAVE'),
                        default => Yii::t('app-salmon2', 'Wave {waveNumber}', [
                            'waveNumber' => $waveNumber,
                        ]),
                    },
                ),
            ]),
            ['class' => 'text-center'],
        );
    }

    private function renderBody(bool $isEggstraWork): string
    {
        $waves = $isEggstraWork
            ? [
                $this->makeData($this->wave1),
                $this->makeData($this->wave2),
                $this->makeData($this->wave3),
                $this->makeData($this->wave4),
                $this->makeData($this->wave5),
            ]
            : [
                $this->makeData($this->wave1),
                $this->makeData($this->wave2),
                $this->makeData($this->wave3),
                $this->makeData($this->extra),
            ];

        return Html::tag(
            'tbody',
            implode(
                '',
                array_filter(
                    [
                        $this->renderResults($waves, $isEggstraWork),
                        $this->renderDangerRate($waves, $isEggstraWork),
                        $this->renderEvents($waves, $isEggstraWork),
                        $this->renderTides($waves, $isEggstraWork),
                        $this->renderGoldenEggs($waves, $isEggstraWork),
                        $this->renderGoldenAppearances($waves, $isEggstraWork),
                        $this->renderSpecialUses($waves, $isEggstraWork),
                    ],
                    static fn (?string $html): bool => $html !== null,
                ),
            ),
        );
    }

    /**
     * @param list<WaveData> $waves
     */
    private function renderResults(array $waves, bool $isEggstraWork): string
    {
        return Html::tag(
            'tr',
            implode('', [
                Html::tag('th', Html::encode(Yii::t('app-results', 'Result'))),
                implode('', array_map(
                    fn (WaveData $wave): string => Html::tag(
                        'td',
                        match ($wave->result) {
                            null => Html::encode('-'),
                            true => Label::widget([
                                'content' => Yii::t('app-salmon2', '✓'),
                                'color' => 'success',
                                'formatter' => $this->formatter,
                            ]),
                            false => Label::widget([
                                'content' => Yii::t('app-salmon2', '✘'),
                                'color' => 'danger',
                                'formatter' => $this->formatter,
                            ]),
                        },
                        ['class' => 'text-center'],
                    ),
                    $waves,
                )),
                $isEggstraWork ? '' : Html::tag('td', ''),
            ]),
        );
    }

    /**
     * @param list<WaveData> $waves
     */
    private function renderDangerRate(array $waves, bool $isEggstraWork): string
    {
        if (!$isEggstraWork) {
            return '';
        }

        return Html::tag(
            'tr',
            implode('', [
                Html::tag('th', Html::encode(Yii::t('app-salmon2', 'Hazard Level'))),
                implode('', array_map(
                    static fn (WaveData $wave): string => Html::tag(
                        'td',
                        $wave->danger === null
                            ? ''
                            : Html::encode(
                                Yii::$app->formatter->asPercent((int)$wave->danger / 100, 0),
                            ),
                        ['class' => 'text-center'],
                    ),
                    $waves,
                )),
            ]),
        );
    }

    /**
     * @param list<WaveData> $waves
     */
    private function renderEvents(array $waves, bool $isEggstraWork): string
    {
        return Html::tag(
            'tr',
            implode('', [
                Html::tag('th', Html::encode(Yii::t('app-salmon-event2', 'Event'))),
                implode('', array_map(
                    static function (WaveData $wave): string {
                        $king = $wave->king;
                        $event = $wave->event;
                        if ($king !== null) {
                            return Html::tag(
                                'td',
                                Html::encode(Yii::t('app-salmon-boss3', $king->name)),
                                ['class' => 'text-center'],
                            );
                        }

                        if ($event !== null) {
                            return Html::tag(
                                'td',
                                Html::encode(Yii::t('app-salmon-event3', $event->name)),
                                ['class' => 'text-center'],
                            );
                        }

                        return Html::tag('td', Html::encode('-'), ['class' => 'text-center']);
                    },
                    $waves,
                )),
                $isEggstraWork ? '' : Html::tag('td', ''),
            ]),
        );
    }

    /**
     * @param list<WaveData> $waves
     */
    private function renderTides(array $waves, bool $isEggstraWork): string
    {
        return Html::tag(
            'tr',
            implode('', [
                Html::tag('th', Html::encode(Yii::t('app-salmon-tide2', 'Water Level'))),
                implode('', array_map(
                    fn (WaveData $wave): string => Html::tag(
                        'td',
                        $this->renderTideCell($wave->tide),
                        ['class' => 'text-center'],
                    ),
                    $waves,
                )),
                $isEggstraWork ? '' : Html::tag('td', ''),
            ]),
        );
    }

    private function renderTideCell(?SalmonWaterLevel2 $tide): string
    {
        if ($tide === null) {
            return Html::encode('-');
        }

        return match ($tide->key) {
            'low' => Progress::widget([
                'barOptions' => ['class' => 'progress-bar-info'],
                'label' => Yii::t('app-salmon-tide2', $tide->name),
                'options' => ['class' => 'm-0'],
                'percent' => 100.0 / 3.0,
            ]),
            'normal' => Progress::widget([
                'barOptions' => ['class' => 'progress-bar-success'],
                'label' => Yii::t('app-salmon-tide2', $tide->name),
                'options' => ['class' => 'm-0'],
                'percent' => 200.0 / 3.0,
            ]),
            'high' => Progress::widget([
                'barOptions' => ['class' => 'progress-bar-danger'],
                'label' => Yii::t('app-salmon-tide2', $tide->name),
                'options' => ['class' => 'm-0'],
                'percent' => 100.0,
            ]),
            default => Html::encode('-'),
        };
    }

    /**
     * @param list<WaveData> $waves
     */
    private function renderGoldenEggs(array $waves, bool $isEggstraWork): string
    {
        return Html::tag(
            'tr',
            implode('', [
                Html::tag(
                    'th',
                    vsprintf('%s %s/<wbr>%s', [
                        Icon::goldenEgg(),
                        Html::encode(Yii::t('app-salmon2', 'Delivers')),
                        Html::encode(Yii::t('app-salmon2', 'Quota')),
                    ]),
                ),
                implode('', array_map(
                    function (WaveData $wave) use ($isEggstraWork): string {
                        $quota = $wave->quota;
                        $deliv = $wave->deliv;
                        if ($quota !== null && $deliv !== null && $quota > 0 && $deliv >= 0) {
                            return Html::tag(
                                'td',
                                implode('', [
                                    Html::tag(
                                        'div',
                                        vsprintf('%s / %s', [
                                            $this->formatter->asInteger($deliv),
                                            $this->formatter->asInteger($quota),
                                        ]),
                                        ['class' => 'text-center'],
                                    ),
                                    Progress::widget([
                                        'barOptions' => [
                                            'class' => $deliv >= $quota ? 'progress-bar-success' : 'progress-bar-danger',
                                        ],
                                        'label' => $this->formatter->asPercent($deliv / $quota, 1),
                                        'options' => ['class' => 'm-0'],
                                        'percent' => min(100, 100 * $deliv / $quota),
                                    ]),
                                    $isEggstraWork
                                        ? Html::tag(
                                            'div',
                                            match (true) {
                                                $deliv >= $quota * 2.0 => Label::widget([
                                                    'content' => Yii::t('app-salmon3', '×{times}', [
                                                        'times' => $this->formatter->asDecimal(2.0, 1),
                                                    ]),
                                                    'color' => 'success',
                                                    'formatter' => $this->formatter,
                                                ]),
                                                $deliv >= $quota * 1.5 => Label::widget([
                                                    'content' => Yii::t('app-salmon3', '×{times}', [
                                                        'times' => $this->formatter->asDecimal(1.5, 1),
                                                    ]),
                                                    'color' => 'info',
                                                    'formatter' => $this->formatter,
                                                ]),
                                                default => '',
                                            },
                                            ['class' => 'mt-1 text-center'],
                                        )
                                        : '',
                                ]),
                            );
                        }

                        return Html::tag('td', Html::encode('-'), ['class' => 'text-center']);
                    },
                    $waves,
                )),
                $isEggstraWork
                    ? ''
                    : Html::tag(
                        'td',
                        Html::encode($this->formatter->asInteger(WaveData::totalDelivered($waves))),
                        ['class' => 'text-center'],
                    ),
            ]),
        );
    }

    /**
     * @param list<WaveData> $waves
     */
    private function renderGoldenAppearances(array $waves, bool $isEggstraWork): string
    {
        return Html::tag(
            'tr',
            implode('', [
                Html::tag(
                    'th',
                    implode(' ', [
                        Icon::goldenEgg(),
                        Html::encode(Yii::t('app-salmon2', 'Appearances')),
                    ]),
                ),
                implode('', array_map(
                    fn (WaveData $wave, int $waveNumber): string => Html::tag(
                        'td',
                        $isEggstraWork || $waveNumber < 4
                            ? $this->formatter->asInteger($wave->apper)
                            : sprintf('(%s)', $this->formatter->asInteger($wave->apper)),
                        ['class' => 'text-center'],
                    ),
                    $waves,
                    range(1, count($waves)),
                )),
                $isEggstraWork
                    ? ''
                    : Html::tag(
                        'td',
                        Html::encode($this->formatter->asInteger(WaveData::totalAppearances($waves))),
                        ['class' => 'text-center'],
                    ),
            ]),
        );
    }

    /**
     * @param list<WaveData> $waves
     */
    private function renderSpecialUses(array $waves, bool $isEggstraWork): string
    {
        return Html::tag(
            'tr',
            implode('', [
                Html::tag('th', Html::encode(Yii::t('app-results', 'Specials'))),
                implode('', array_map(
                    fn (WaveData $wave): string => Html::tag(
                        'td',
                        $this->renderSpecialsCell($wave->specials),
                        ['class' => 'text-center'],
                    ),
                    $waves,
                )),
                $isEggstraWork ? '' : Html::tag('td', ''),
            ]),
        );
    }

    private function makeData(?SalmonWave3 $wave): WaveData
    {
        $isEggstraWork = $this->job->is_eggstra_work;
        $isGoldenEggWave = $isEggstraWork || $wave?->wave < 4;

        return new WaveData(
            result: $wave === null
                ? null
                : WaveData::resultOf($isEggstraWork, $this->job->clear_waves, $this->job->clear_extra, $wave->wave),
            event: $wave?->event,
            king: !$isEggstraWork && $wave?->wave === 4 ? $this->job->kingSalmonid : null,
            tide: $wave?->tide,
            quota: $isGoldenEggWave ? $wave?->golden_quota : null,
            deliv: $isGoldenEggWave ? $wave?->golden_delivered : null,
            apper: $wave?->golden_appearances,
            danger: $isEggstraWork ? $wave?->danger_rate : null,
            specials: $wave === null
                ? []
                : ArrayHelper::sort(
                    $wave->salmonSpecialUse3s,
                    static fn (SalmonSpecialUse3 $a, SalmonSpecialUse3 $b): int => $a->special_id <=> $b->special_id,
                ),
        );
    }

    /**
     * @param SalmonSpecialUse3[] $specials
     */
    private function renderSpecialsCell(array $specials): string
    {
        return implode('', ArrayHelper::getColumn(
            $specials,
            static fn (SalmonSpecialUse3 $info): string => implode(' ', [
                str_repeat(
                    Icon::s3Special($info->special) . ' ',
                    $info->count,
                ),
            ]),
        ));
    }
}
