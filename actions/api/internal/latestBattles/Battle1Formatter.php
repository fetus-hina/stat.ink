<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\internal\latestBattles;

use DateTimeImmutable;
use Yii;
use app\models\Battle;
use statink\yii2\stages\spl1\StagesAsset;
use yii\helpers\Url;

use function in_array;
use function sprintf;
use function vsprintf;

trait Battle1Formatter
{
    use UserFormatter;

    /**
     * @return array<string, mixed>
     */
    protected function formatBattle1(Battle $battle): array
    {
        $am = Yii::$app->assetManager;
        $stageAsset = $am->getBundle(StagesAsset::class, true);

        return [
            'id' => $battle->id,
            'image' => $battle->battleImageResult !== null
                ? $battle->battleImageResult->url
                : null,
            'thumbnail' => null,
            'isWin' => $battle->is_win,
            'mode' => null,
            'stage' => $battle->map !== null
                ? [
                    'name' => Yii::t('app-map', $battle->map->name),
                    'key' => $battle->map->key,
                    'image' => [
                        'lose' => Url::to(
                            $am->getAssetUrl($stageAsset, "gray-blur/{$battle->map->key}.jpg"),
                            true,
                        ),
                        'normal' => Url::to(
                            $am->getAssetUrl($stageAsset, "daytime/{$battle->map->key}.jpg"),
                            true,
                        ),
                        'win' => Url::to(
                            $am->getAssetUrl($stageAsset, "daytime-blur/{$battle->map->key}.jpg"),
                            true,
                        ),
                    ],
                ]
                : null,
            'summary' => (static function () use ($battle): ?string {
                if ($battle->map === null && $battle->is_win === null) {
                    return null;
                }
                $map = '?';
                $result = '?';
                if ($battle->map !== null) {
                    $map = Yii::t('app-map', $battle->map->name);
                }
                if ($battle->is_win !== null) {
                    $result = Yii::t('app-results', $battle->is_win ? 'Won' : 'Lost');
                }
                return sprintf('%s @%s', $result, $map);
            })(),
            'summary2' => (static function () use ($battle): ?string {
                $lobby = $battle->lobby;
                $rule = $battle->rule;
                if ($lobby === null || $rule === null) {
                    return null;
                }

                switch ($lobby->key) {
                    case 'fest':
                        return Yii::t('app-rule', 'Splatfest');

                    case 'private':
                        return Yii::t('app-rule', 'Private Battle');

                    case 'squad_2':
                    case 'squad_3':
                    case 'squad_4':
                        if (in_array($rule->key, ['area', 'yagura', 'hoko'], true)) {
                            return vsprintf('%s, %s', [
                                Yii::t('app-rule', $rule->name),
                                match ($lobby->key) {
                                    'squad_2' => Yii::t('app-rule', 'Squad Battle (Twin)'),
                                    'squad_3' => Yii::t('app-rule', 'Squad Battle (Tri)'),
                                    'squad_4' => Yii::t('app-rule', 'Squad Battle (Quad)'),
                                },
                            ]);
                        }
                        break;

                    case 'standard': // turf war or ranked battle
                        if ($rule->key === 'nawabari') {
                            return Yii::t('app-rule', 'Turf War');
                        } elseif (in_array($rule->key, ['area', 'yagura', 'hoko'], true)) {
                            return vsprintf('%s, %s', [
                                Yii::t('app-rule', $rule->name),
                                Yii::t('app-rule', 'Ranked Battle'),
                            ]);
                        }
                        break;
                }
                return null;
            })(),
            'time' => new DateTimeImmutable($battle->end_at ?? $battle->at)->getTimestamp(),
            'rule' => $battle->rule !== null
                ? [
                    'icon' => null,
                    'key' => $battle->rule->key,
                    'name' => Yii::t('app-rule', $battle->rule->name),
                ]
                : null,
            'url' => Url::to(
                ['show/battle',
                    'battle' => $battle->id,
                    'screen_name' => $battle->user->screen_name,
                ],
                true,
            ),
            'user' => self::formatUser($battle->user),
            'variant' => 'splatoon1',
        ];
    }
}
