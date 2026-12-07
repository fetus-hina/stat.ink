<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use Yii;
use app\assets\UserMiniinfoAsset;
use app\components\i18n\Formatter;
use app\models\SalmonStats2;
use app\models\User;
use yii\base\Event;
use yii\base\Widget;
use yii\bootstrap\BootstrapAsset;
use yii\helpers\Html;
use yii\web\View;

use function array_map;
use function implode;
use function ob_get_clean;
use function ob_start;
use function sprintf;

use const SORT_DESC;

class SalmonUserInfo extends Widget
{
    public User $user;

    #[Override]
    public function init(): void
    {
        parent::init();

        $view = $this->view;
        if ($view instanceof View) {
            BootstrapAsset::register($view);
            UserMiniinfoAsset::register($view);
        }
    }

    #[Override]
    public function getId($autoGenerate = true): string
    {
        return 'user-miniinfo';
    }

    #[Override]
    public function run(): string
    {
        return Html::tag(
            'div',
            Html::tag(
                'div',
                implode('', [
                    $this->renderIconAndName(),
                    $this->renderData(),
                    $this->renderLinkToBattles(),
                    '<hr>',
                    $this->renderActivity(),
                    '<hr>',
                    $this->renderLinks(),
                ]),
                ['id' => 'user-miniinfo-box'],
            ),
            [
                'id' => $this->id,
                'itemscope' => null,
                'itemtype' => 'http://schema.org/Person',
                'itemprop' => 'author',
            ],
        );
    }

    protected function renderIconAndName(): string
    {
        return Html::tag(
            'h2',
            Html::a(
                implode('', [
                    $this->renderIcon(),
                    $this->renderName(),
                ]),
                ['show-user/profile', 'screen_name' => $this->user->screen_name],
            ),
        );
    }

    protected function renderIcon(): string
    {
        return Html::tag(
            'span',
            Html::img(
                $this->user->iconUrl,
                [
                    'width' => 48,
                    'height' => 48,
                    'alt' => '',
                    'itemprop' => 'image',
                ],
            ),
            ['class' => 'miniinfo-user-icon'],
        );
    }

    protected function renderName(): string
    {
        return Html::tag('span', Html::encode($this->user->name), [
            'class' => 'miniinfo-user-name',
            'itemprop' => 'name',
        ]);
    }

    protected function renderData(): string
    {
        $fmt = Yii::createObject([
            'class' => Formatter::class,
            'nullDisplay' => Yii::t('app', 'N/A'),
        ]);
        $stats = $this->getUserStats();
        // A total that is null counts as 0, as it did
        $avg = static fn (?int $value, int $decimal = 1): string => $fmt->asDecimal(
            $stats->work_count > 0 ? ($value ?? 0) / $stats->work_count : null,
            $decimal,
        );
        $data = [
            [
                'label' => Yii::t('app-salmon2', 'Jobs'),
                'value' => Html::a(
                    Html::encode($fmt->asInteger($stats->work_count)),
                    ['salmon/index', 'screen_name' => $this->user->screen_name],
                ),
                'valueFormat' => 'raw',
                'formatter' => $fmt,
            ],
            [
                'label' => Yii::t('app-salmon2', 'Ttl. Pts.'),
                'labelTitle' => Yii::t('app-salmon2', 'Total Points'),
                'value' => $stats->total_point,
                'valueTitle' => $fmt->asInteger($stats->total_point),
                'valueFormat' => 'metricPrefixed',
                'formatter' => $fmt,
            ],
            [
                'label' => Yii::t('app-salmon2', 'Avg. Pts.'),
                'labelTitle' => Yii::t('app-salmon2', 'Average Points'),
                'value' => $avg($stats->total_point, 1),
                'formatter' => $fmt,
            ],
            [
                'label' => Yii::t('app-salmon2', 'Golden'),
                'labelTitle' => Yii::t('app-salmon2', 'Average Golden Eggs'),
                'value' => $avg($stats->total_golden_eggs),
                'formatter' => $fmt,
            ],
            [
                'label' => Yii::t('app-salmon2', 'Pwr Eggs'),
                'labelTitle' => Yii::t('app-salmon2', 'Average Power Eggs'),
                'value' => $avg($stats->total_eggs),
                'formatter' => $fmt,
            ],
            [
                'label' => Yii::t('app-salmon2', 'Rescued'),
                'labelTitle' => Yii::t('app-salmon2', 'Average Rescued'),
                'value' => $avg($stats->total_rescued),
                'formatter' => $fmt,
            ],
            [
                'label' => Yii::t('app-salmon2', 'Ttl. Gold'),
                'labelTitle' => Yii::t('app-salmon2', 'Total Golden Eggs'),
                'value' => $stats->total_golden_eggs,
                'valueTitle' => $fmt->asInteger($stats->total_golden_eggs),
                'valueFormat' => 'metricPrefixed',
                'formatter' => $fmt,
            ],
            [
                'label' => Yii::t('app-salmon2', 'Ttl. Eggs'),
                'labelTitle' => Yii::t('app-salmon2', 'Total Power Eggs'),
                'value' => $stats->total_eggs,
                'valueTitle' => $fmt->asInteger($stats->total_eggs),
                'valueFormat' => 'metricPrefixed',
                'formatter' => $fmt,
            ],
            [
                'label' => Yii::t('app-salmon2', 'Ttl. Rescued'),
                'labelTitle' => Yii::t('app-salmon2', 'Total Rescued'),
                'value' => $stats->total_rescued,
                'valueTitle' => $fmt->asInteger($stats->total_rescued),
                'valueFormat' => 'metricPrefixed',
                'formatter' => $fmt,
            ],
        ];
        $datetime = '';
        if (!$stats->isNewRecord && ($stats->work_count ?? 0) !== 0) {
            ob_start();
            $historyWidget = SalmonStatsHistoryWidget::begin(['user' => $this->user]);
            SalmonStatsHistoryWidget::end();
            $historyWidgetHtml = ob_get_clean();

            Yii::$app->view->on(
                View::EVENT_END_BODY,
                static function (Event $event) use ($historyWidgetHtml): void {
                    echo $historyWidgetHtml;
                },
            );

            $datetime = Html::tag(
                'div',
                Html::tag(
                    'div',
                    implode(' ', [
                        Html::encode(Yii::t('app-salmon2', 'As of {datetime}', [
                            'datetime' => $fmt->asDatetime($stats->as_of, 'medium'),
                        ])),
                        Html::a(
                            Html::encode(Yii::t('app', 'History')) . (string)FA::far('clone')->fw(),
                            sprintf('#%s', $historyWidget->id),
                            [
                                'class' => 'btn btn-default btn-sm',
                                'data-toggle' => 'modal',
                            ],
                        ),
                    ]),
                    ['class' => 'user-label text-right'],
                ),
                [
                    'class' => 'col-xs-12',
                    'style' => [
                        'margin-top' => '10px',
                    ],
                ],
            );
        }
        return Html::tag(
            'div',
            implode('', array_map(
                static fn (array $item): string => MiniinfoData::widget($item),
                $data,
            )) . $datetime,
            ['class' => 'row'],
        );
    }

    protected function renderLinkToBattles(): string
    {
        return Html::tag(
            'div',
            Html::a(
                implode('', [
                    '<span class="fas ra-fw fa-paint-roller"></span>',
                    Html::tag('span', Html::encode(Yii::t('app', 'Battles'))),
                    '<span class="fas fa-angle-right"></span>',
                ]),
                ['show-v2/user', 'screen_name' => $this->user->screen_name],
                [
                    'class' => 'btn btn-sm btn-block btn-default',
                ],
            ),
            ['class' => 'miniinfo-databox'],
        );
    }

    protected function renderActivity(): string
    {
        return Html::tag('div', implode('', [
            Html::tag(
                'div',
                Html::encode(Yii::t('app', 'Activity')),
                ['class' => 'user-label'],
            ),
            Html::tag(
                'div',
                ActivityWidget::widget([
                    'user' => $this->user,
                    'months' => 4,
                    'longLabel' => false,
                    'size' => 9,
                    'only' => 'salmon2',
                ]),
                ['class' => 'table-responsive bg-white text-body'],
            ),
        ]), ['class' => 'miniinfo-databox']);
    }

    protected function renderLinks(): string
    {
        return MiniinfoUserLink::widget([
            'user' => $this->user,
        ]);
    }

    private function getUserStats(): SalmonStats2
    {
        $model = SalmonStats2::find()
            ->andWhere(['user_id' => $this->user->id])
            ->orderBy(['as_of' => SORT_DESC])
            ->limit(1)
            ->one();

        // なければダミーデータを返す
        return $model ?: new SalmonStats2();
    }
}
