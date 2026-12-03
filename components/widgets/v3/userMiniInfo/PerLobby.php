<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\v3\userMiniInfo;

use Override;
use TypeError;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\widgets\v3\Rank;
use app\models\Rank3;
use app\models\User;
use app\models\UserStat3;
use app\models\UserStat3XMatch;
use yii\base\Widget;
use yii\helpers\Html;
use yii\widgets\DetailView;

use function array_map;
use function implode;
use function is_string;

use const SORT_ASC;

final class PerLobby extends Widget
{
    public ?User $user = null;
    public ?UserStat3 $model = null;

    /**
     * @var array{Rank3, ?int}|null
     */
    public ?array $peakRank = null;

    #[Override]
    public function run(): string
    {
        $user = $this->user;
        $model = $this->model;
        if (!$user || !$model) {
            return '';
        }

        return implode('', [
            $this->renderHeader($user, $model),
            $this->renderContent($user, $model),
            $model->lobby?->key === 'xmatch'
                ? $this->renderXMatch($user, $model)
                : '',
        ]);
    }

    private function renderHeader(User $user, UserStat3 $model): string
    {
        return Html::tag(
            'p',
            Html::encode(Yii::t('app-lobby3', $model->lobby->name ?? '')),
            ['class' => 'label-user mb-1'],
        );
    }

    private function renderContent(User $user, UserStat3 $model): string
    {
        return Html::tag(
            'div',
            DetailView::widget([
                'options' => [
                    'tag' => 'div',
                ],
                'model' => $model,
                'template' => Html::tag(
                    'div',
                    implode('', [
                        Html::tag('div', '{label}', [
                            'class' => 'user-label auto-tooltip',
                            'title' => '{label}',
                        ]),
                        Html::tag('div', '{value}', [
                            'class' => 'user-number',
                        ]),
                    ]),
                    ['class' => 'col-4 col-xs-4'],
                ),
                'attributes' => $this->getListAttributes($user, $model),
            ]),
            ['class' => 'row'],
        );
    }

    /**
     * @return array<array<string, mixed>>
     */
    private function getListAttributes(User $user, UserStat3 $model): array
    {
        switch ($model->lobby?->key) {
            case 'regular':
            case 'splatfest_challenge':
            case 'splatfest_open':
                return $this->getListAttributesForTurfWar($user, $model);

            case 'bankara_challenge':
            case 'bankara_open':
                return $this->getListAttributesForBankara($user, $model);

            case 'xmatch':
                return $this->getListAttributesForXMatch($user, $model);
            // case 'league':
        }

        return $this->getListDefaultAttributes($user, $model);
    }

    /**
     * @return array<array<string, mixed>>
     */
    private function getListDefaultAttributes(User $user, UserStat3 $model): array
    {
        return [
            self::attribute(require __DIR__ . '/items/battles.php'),
            self::attribute(require __DIR__ . '/items/win-pct.php'),
            self::attribute(require __DIR__ . '/items/inked-per-min.php'),
            self::attribute(require __DIR__ . '/items/kill-per-min.php'),
            self::attribute(require __DIR__ . '/items/death-per-min.php'),
            self::attribute(require __DIR__ . '/items/kill-ratio.php'),
        ];
    }

    /**
     * @return array<array<string, mixed>>
     */
    private function getListAttributesForTurfWar(User $user, UserStat3 $model): array
    {
        return [
            self::attribute(require __DIR__ . '/items/battles.php'),
            self::attribute(require __DIR__ . '/items/win-pct.php'),
            $model->lobby?->key === 'splatfest_challenge'
                ? self::attribute(require __DIR__ . '/items/fest-power.php')
                : self::attribute(require __DIR__ . '/items/inked.php'),
            self::attribute(require __DIR__ . '/items/kill.php'),
            self::attribute(require __DIR__ . '/items/death.php'),
            self::attribute(require __DIR__ . '/items/kill-ratio.php'),
        ];
    }

    /**
     * @return array<array<string, mixed>>
     */
    private function getListAttributesForBankara(User $user, UserStat3 $model): array
    {
        return [
            self::attribute(require __DIR__ . '/items/battles.php'),
            self::attribute(require __DIR__ . '/items/win-pct.php'),
            $this->attrPeakRank(),
            self::attribute(require __DIR__ . '/items/kill-per-min.php'),
            self::attribute(require __DIR__ . '/items/death-per-min.php'),
            self::attribute(require __DIR__ . '/items/kill-ratio.php'),
        ];
    }

    /**
     * @return array<array<string, mixed>>
     */
    private function getListAttributesForXMatch(User $user, UserStat3 $model): array
    {
        return [
            self::attribute(require __DIR__ . '/items/battles.php'),
            self::attribute(require __DIR__ . '/items/win-pct.php'),
            self::attribute(require __DIR__ . '/items/empty.php'),
            self::attribute(require __DIR__ . '/items/kill-per-min.php'),
            self::attribute(require __DIR__ . '/items/death-per-min.php'),
            self::attribute(require __DIR__ . '/items/kill-ratio.php'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function attrPeakRank(): array
    {
        $peakRank = $this->peakRank;
        if (!$peakRank) {
            return self::attribute(require __DIR__ . '/items/empty.php');
        }

        return [
            'label' => Yii::t('app', 'Peak'),
            'format' => 'raw',
            'value' => static function () use ($peakRank): string {
                [$rank, $sPlus] = $peakRank;
                return Rank::widget([
                    'model' => $rank,
                    'splus' => $sPlus,
                ]);
            },
        ];
    }

    private function renderXMatch(User $user, UserStat3 $mainStatModel): string
    {
        $models = UserStat3XMatch::find()
            ->innerJoinWith(['rule'], true)
            ->andWhere(['user_id' => $user->id])
            ->orderBy(['{{%rule3}}.[[rank]]' => SORT_ASC])
            ->all();

        return implode(
            '',
            array_map(
                static fn (UserStat3XMatch $model): string => Html::tag(
                    'div',
                    implode(
                        '',
                        [
                            // Rule header for X match
                            Html::tag(
                                'p',
                                Html::encode(Yii::t('app-rule3', $model->rule->name)),
                                ['class' => 'label-user mb-1'],
                            ),
                            Html::tag(
                                'div',
                                DetailView::widget([
                                    'options' => [
                                        'tag' => 'div',
                                    ],
                                    'model' => $model,
                                    'template' => Html::tag(
                                        'div',
                                        implode('', [
                                            Html::tag('div', '{label}', [
                                                'class' => 'user-label auto-tooltip',
                                                'title' => '{label}',
                                            ]),
                                            Html::tag('div', '{value}', [
                                                'class' => 'user-number',
                                            ]),
                                        ]),
                                        ['class' => 'col-4 col-xs-4'],
                                    ),
                                    'attributes' => [
                                        self::attribute(require __DIR__ . '/items/battles.php'),
                                        self::attribute(require __DIR__ . '/items/win-pct.php'),
                                        self::attribute(require __DIR__ . '/items/x-power.php'),
                                    ],
                                ]),
                                ['class' => 'row'],
                            ),
                        ],
                    ),
                    ['class' => 'mt-2'],
                ),
                $models,
            ),
        );
    }

    /**
     * Checks an attribute of the DetailView, which an item file returns
     *
     * @return array<string, mixed>
     * @throws TypeError
     */
    private static function attribute(mixed $config): array
    {
        $attribute = [];
        foreach (TypeHelper::array($config) as $key => $value) {
            $attribute[is_string($key) ? $key : throw new TypeError('The key of an attribute is not a string')] = $value;
        }

        return $attribute;
    }
}
