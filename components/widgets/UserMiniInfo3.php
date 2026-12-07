<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use Yii;
use app\actions\show\v3\stats\RuleTrendAction;
use app\assets\UserMiniinfoAsset;
use app\components\widgets\v3\userMiniInfo\PerLobby;
use app\components\widgets\v3\userMiniInfo\Total;
use app\models\Lobby3;
use app\models\LobbyGroup3;
use app\models\Rank3;
use app\models\User;
use app\models\UserStat3;
use yii\base\Widget;
use yii\bootstrap\Tabs;
use yii\helpers\Html;
use yii\web\View;

use function array_filter;
use function array_keys;
use function array_map;
use function array_values;
use function implode;
use function usort;
use function vsprintf;

use const SORT_ASC;

final class UserMiniInfo3 extends Widget
{
    public string $id = 'user-miniinfo';
    public User $user;

    public ?Lobby3 $activeLobby = null;

    #[Override]
    public function run(): string
    {
        $view = $this->view;
        if ($view instanceof View) {
            UserMiniinfoAsset::register($view);
        }

        $groups = $this->getData($this->user);

        return Html::tag(
            'div',
            Html::tag(
                'div',
                implode('', [
                    $this->renderHeading(),
                    implode('<hr>', array_filter(
                        [
                            $this->renderStatsTotal($groups),
                            $this->renderStatsLobbies($groups),
                            $this->renderLinkToSalmon(),
                            $this->renderActivity(),
                            $this->renderLinkStats(),
                        ],
                        static fn (?string $item): bool => $item !== null,
                    )),
                ]),
                ['id' => $this->id . '-box'],
            ),
            [
                'id' => $this->id,
                'itemprop' => 'author',
                'itemscope' => true,
                'itemtype' => 'http://schema.org/Person',
            ],
        );
    }

    private function renderHeading(): string
    {
        return Html::tag(
            'h2',
            Html::a(
                implode('', [
                    $this->renderUserIcon(),
                    $this->renderUserName(),
                ]),
                ['show-user/profile',
                    'screen_name' => $this->user->screen_name,
                ],
            ),
        );
    }

    private function renderUserIcon(): string
    {
        return Html::tag(
            'span',
            UserIcon::widget([
                'user' => $this->user,
                'options' => [
                    'height' => '48',
                    'width' => '48',
                ],
            ]),
            ['class' => 'miniinfo-user-icon'],
        );
    }

    private function renderUserName(): string
    {
        return Html::tag(
            'span',
            Html::encode($this->user->name),
            [
                'class' => 'miniinfo-user-name',
                'itemprop' => 'name',
            ],
        );
    }

    /**
     * @param array{group: ?LobbyGroup3, stats: UserStat3[]}[] $models
     */
    private function renderStatsTotal(array $models): string
    {
        return Total::widget([
            'user' => $this->user,
            'statsList' => $this->flattenStats($models),
        ]);
    }

    /**
     * @param array{group: ?LobbyGroup3, stats: UserStat3[]}[] $models
     */
    private function renderStatsLobbies(array $models): ?string
    {
        if ($models === []) {
            return null;
        }

        $view = $this->view;
        if ($view instanceof View) {
            $view->registerCss(vsprintf('#%s .nav>li>a{%s}', [
                $this->id,
                'padding:5px 10px',
            ]));
        }

        $peakRankInfo = $this->makePeakRankInfo(
            $this->flattenStats($models),
        );

        $defaultTab = $this->decideDefaultLobbyTab($models);

        return Tabs::widget([
            'items' => array_filter(
                array_map(
                    fn (array $groupInfo): ?array => $groupInfo['group'] !== null
                        ? [
                            'active' => $defaultTab === $groupInfo['group']->key,
                            'encode' => false,
                            'label' => Icon::s3Lobby($groupInfo['group']),
                            'content' => implode('', array_map(
                                fn (UserStat3 $stat): string => Html::tag(
                                    'div',
                                    PerLobby::widget([
                                        'user' => $this->user,
                                        'model' => $stat,
                                        'peakRank' => $peakRankInfo,
                                    ]),
                                    ['class' => 'mt-2'],
                                ),
                                $groupInfo['stats'],
                            )),
                        ]
                        : null,
                    $models,
                ),
                static fn (?array $conf): bool => $conf !== null,
            ),
        ]);
    }

    private function renderLinkToSalmon(): string
    {
        return Html::tag(
            'div',
            Html::a(
                implode(' ', [
                    Icon::s3Salmon(),
                    Html::encode(Yii::t('app-salmon2', 'Salmon Run')),
                    Icon::subPage(),
                ]),
                ['salmon-v3/index',
                    'screen_name' => $this->user->screen_name,
                ],
                [
                    'class' => [
                        'btn',
                        'btn-block',
                        'btn-default',
                        'btn-sm',
                    ],
                ],
            ),
            [
                'class' => 'miniinfo-databox mt-0',
            ],
        );
    }

    private function renderActivity(): string
    {
        return Html::tag(
            'div',
            implode('', [
                Html::tag(
                    'div',
                    Html::encode(Yii::t('app', 'Activity')),
                    ['class' => 'label-user'],
                ),
                Html::tag(
                    'div',
                    ActivityWidget::widget([
                        'user' => $this->user,
                        'months' => 4,
                        'longLabel' => false,
                        'size' => 9,
                        'only' => 'spl3',
                    ]),
                    ['class' => 'table-responsive bg-white text-body'],
                ),
            ]),
            ['class' => 'miniinfo-databox'],
        );
    }

    private function renderLinkStats(): string
    {
        $user = $this->user;
        $links = [
            Yii::t('app-user-mini-info', 'Stats (Win %)') => ['show-v3/stats-win-rate', 'screen_name' => $user->screen_name],
            Yii::t('app-user-mini-info', 'Stats (by Mode)') => [
                'show-v3/stats-rule-trend',
                'screen_name' => $user->screen_name,
                'rule' => RuleTrendAction::DEFAULT_RULE,
            ],
            Yii::t('app-user-mini-info', 'Stats (by Mode and Stage)') => ['show-v3/stats-map-rule', 'screen_name' => $user->screen_name],
            Yii::t('app-user-mini-info', 'Stats (by Weapon)') => ['show-v3/stats-weapons', 'screen_name' => $user->screen_name],
            Yii::t('app-user-mini-info', 'Stats (X Power)') => ['show-v3/stats-season-x-power', 'screen_name' => $user->screen_name],
            Yii::t('app-user-mini-info', 'Stats (Medals)') => ['show-v3/stats-medal', 'screen_name' => $user->screen_name],
            Yii::t('app', 'Badge Progress') => ['show-v3/stats-badge', 'screen_name' => $user->screen_name],
            Yii::t('app-user-mini-info', 'Daily Report') => ['show-v3/stats-daily-report', 'screen_name' => $user->screen_name],
            Yii::t('app-user-mini-info', 'Monthly Report') => ['show-v3/stats-monthly-report', 'screen_name' => $user->screen_name],
        ];

        return Html::tag(
            'ul',
            implode('', array_map(
                static fn (string $text, array $link): string => Html::tag(
                    'li',
                    implode(' ', [
                        Icon::stats(),
                        Html::a(
                            Html::encode($text),
                            $link,
                        ),
                    ]),
                    [
                        'class' => 'm-0 p-0',
                        'style' => 'list-style-type:none',
                    ],
                ),
                array_keys($links),
                array_values($links),
            )),
            [
                'class' => 'mt-3 mb-0 p-0',
                'style' => 'list-style-type:none',
            ],
        );
    }

    /**
     * @return array{group: ?LobbyGroup3, stats: UserStat3[]}[]
     */
    private function getData(User $user): array
    {
        $statsList = UserStat3::find()
            ->joinWith(
                ['lobby', 'lobby.group'],
                true,
            )
            ->with(['peakRank', 'user'])
            ->andWhere(['user_id' => (int)$user->id])
            ->orderBy([
                '{{%lobby_group3}}.rank' => SORT_ASC,
                '{{%lobby3}}.rank' => SORT_ASC,
            ])
            ->all();

        $results = [];
        foreach ($statsList as $stats) {
            $group = $stats->lobby !== null ? $stats->lobby->group : null;
            $groupKey = $group !== null ? $group->key : '';
            if (!isset($results[$groupKey])) {
                $results[$groupKey] = [
                    'group' => $group,
                    'stats' => [],
                ];
            }
            $results[$groupKey]['stats'][] = $stats;
        }

        return array_values($results);
    }

    /**
     * @param array{group: ?LobbyGroup3, stats: UserStat3[]}[] $models
     * @return UserStat3[]
     */
    private function flattenStats(array $models): array
    {
        $statsList = [];
        foreach ($models as $group) {
            foreach ($group['stats'] as $stats) {
                $statsList[] = $stats;
            }
        }

        return $statsList;
    }

    /**
     * @param array{group: ?LobbyGroup3, stats: UserStat3[]}[] $models
     */
    private function decideDefaultLobbyTab(array $models): ?string
    {
        $result = null;
        $importance = -1;
        foreach ($models as $model) {
            $group = $model['group'];
            if ($group !== null) {
                if ($this->activeLobby?->group->key === $group->key) {
                    return $group->key;
                }

                if ($group->importance > $importance) {
                    $result = $group->key;
                    $importance = $group->importance;
                }
            }
        }

        return $result;
    }

    /**
     * @param UserStat3[] $models
     * @return array{0: Rank3, 1: ?int}|null
     */
    private function makePeakRankInfo(array $models): ?array
    {
        /**
         * @var array<array{Rank3, ?int}> $list
         */
        $list = array_filter(
            array_map(
                static fn (UserStat3 $model): ?array => $model->peakRank !== null
                    ? [$model->peakRank, $model->peak_s_plus]
                    : null,
                $models,
            ),
            static fn (?array $info): bool => $info !== null,
        );

        if ($list === []) {
            return null;
        }

        usort(
            $list,
            static fn (array $a, array $b): int => $b[0]->rank <=> $a[0]->rank
                ?: (int)($b[1] ?? -1) <=> (int)($a[1] ?? -1),
        );

        return $list[0];
    }
}
