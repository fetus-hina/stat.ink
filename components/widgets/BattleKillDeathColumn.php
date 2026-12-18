<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use Yii;
use app\components\helpers\KillRatio;
use yii\base\Widget;
use yii\helpers\Html;
use yii\i18n\Formatter;

use function array_filter;
use function array_map;
use function implode;
use function vsprintf;

/**
 * @property-read float|null $killRatio
 */
final class BattleKillDeathColumn extends Widget
{
    public ?int $kill = null;
    public ?int $death = null;
    public ?int $assist = null;
    public ?int $kill_or_assist = null;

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
        return Html::tag(
            'div',
            implode('', array_map(
                static fn (string $html): string => Html::tag('div', $html),
                array_filter(
                    [
                        implode(' ', array_filter(
                            [
                                $this->renderValues(),
                                $this->renderLabel(),
                            ],
                            static fn (?string $v): bool => $v !== null,
                        )),
                        implode(' ', array_filter(
                            [
                                $this->renderKillRatio(),
                            ],
                            static fn (?string $v): bool => $v !== null,
                        )),
                    ],
                    static fn (string $v): bool => $v !== '',
                ),
            )),
            ['id' => $this->id],
        );
    }

    public function renderValues(): ?string
    {
        $kHtml = $this->renderKDValue($this->kill, Yii::t('app-results', 'Kills'));
        $dHtml = $this->renderKDValue($this->death, Yii::t('app-results', 'Deaths'));

        if ($this->kill === null) {
            if ($this->assist === null && $this->kill_or_assist === null) {
                $kPart = $kHtml; // should be "?"
            } else {
                // only "K+A" known
                $kPart = vsprintf('《%s》', [
                    $this->renderKDValue($this->kill_or_assist, Yii::t('app-results', 'Kill or Assist')),
                ]);
            }
        } elseif ($this->assist === null) {
            $kPart = $kHtml;
        } else {
            $kPart = vsprintf('%s %s', [
                $kHtml,
                Html::tag(
                    'small',
                    vsprintf('+ %s', [
                        $this->renderKDValue($this->assist, Yii::t('app-results', 'Assists')),
                    ]),
                    ['class' => 'text-muted'],
                ),
            ]);

            // $kPart = vsprintf('%s (+ %s)', [
            //     $kHtml,
            //     $this->renderKDValue($this->assist, Yii::t('app', 'Assists')),
            // ]);
        }

        return vsprintf('%s / %s', [
            $kPart,
            $dHtml,
        ]);
    }

    private function renderKDValue(?int $value, string $label): string
    {
        return Html::tag(
            'span',
            $value !== null
                ? $this->formatter->asInteger($value)
                : $this->formatter->asText('?'),
            [
                'class' => 'auto-tooltip',
                'title' => $label,
            ],
        );
    }

    public function renderLabel(): ?string
    {
        if ($this->kill === null || $this->death === null) {
            return null;
        }

        if ($this->kill > $this->death) {
            return Label::widget([
                'content' => '>',
                'color' => 'success',
                'formatter' => $this->formatter,
            ]);
        } elseif ($this->kill < $this->death) {
            return Label::widget([
                'content' => '<',
                'color' => 'danger',
                'formatter' => $this->formatter,
            ]);
        } else {
            return Label::widget([
                'content' => '=',
                'color' => 'default',
                'formatter' => $this->formatter,
            ]);
        }
    }

    public function renderKillRatio(): ?string
    {
        if ($this->kill === null || $this->death === null) {
            return null;
        }

        return Html::tag(
            'span',
            $this->formatter->asText(vsprintf('%s: %s', [
                Yii::t('app-results', 'Kill Ratio'),
                $this->killRatio === null
                    ? Yii::t('app', 'N/A')
                    : $this->formatter->asDecimal($this->killRatio, 2),
            ])),
            [
                'class' => 'auto-tooltip',
                'title' => vsprintf('%s: %s', [
                    Yii::t('app-results', 'Kill Rate'),
                    $this->kill === 0 && $this->death === 0
                        ? Yii::t('app', 'N/A')
                        : $this->formatter->asPercent(
                            $this->kill / ($this->kill + $this->death),
                            2,
                        ),
                ]),
            ],
        );
    }

    /**
     * @see KillRatio::fromCounts()
     */
    public function getKillRatio(): ?float
    {
        return $this->kill === null || $this->death === null
            ? null
            : KillRatio::fromCounts($this->kill, $this->death);
    }
}
