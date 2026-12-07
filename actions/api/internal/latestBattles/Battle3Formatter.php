<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\internal\latestBattles;

use Yii;
use app\assets\s3PixelIcons\LobbyIconAsset;
use app\assets\s3PixelIcons\ModeBackgroundAsset;
use app\assets\s3PixelIcons\RuleIconAsset;
use app\components\helpers\TypeHelper;
use app\models\Battle3;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;
use yii\web\AssetManager;

use function rawurlencode;
use function strtotime;
use function vsprintf;

trait Battle3Formatter
{
    use UserFormatter;

    /**
     * @return array<string, mixed>
     */
    protected function formatBattle3(Battle3 $battle): array
    {
        return [
            'id' => $battle->uuid,
            'image' => self::image3($battle),
            'thumbnail' => self::thumb3($battle),
            'isWin' => self::isWin3($battle),
            'mode' => self::mode3($battle),
            'stage' => null,
            'summary' => self::summary3a($battle),
            'summary2' => self::summary3b($battle),
            'time' => strtotime($battle->end_at ?: $battle->created_at),
            'rule' => self::rule3($battle),
            'url' => self::url3($battle),
            'user' => self::formatUser($battle->user),
            'variant' => 'splatoon3',
        ];
    }

    private static function image3(Battle3 $model): ?string
    {
        if ($model->battleImageResult3 !== null) {
            return Url::to(
                Yii::getAlias('@imageurl') . '/' . $model->battleImageResult3->filename,
                true,
            );
        }

        if (ArrayHelper::getValue(Yii::$app->params, 'useS3ImgGen') === true) {
            return vsprintf('https://s3-img-gen.stats.ink/results/%s/%s.jpg', [
                rawurlencode(Yii::$app->language),
                rawurlencode($model->uuid),
            ]);
        }

        $lobby = $model->lobby;
        if ($lobby !== null) {
            $am = TypeHelper::instanceOf(Yii::$app->assetManager, AssetManager::class);
            return $am->getAssetUrl(
                $am->getBundle(ModeBackgroundAsset::class),
                "{$lobby->key}.png",
            );
        }

        return null;
    }

    private static function thumb3(Battle3 $model): ?string
    {
        if ($model->battleImageResult3 !== null) {
            return null;
        }

        if (ArrayHelper::getValue(Yii::$app->params, 'useS3ImgGen') === true) {
            return vsprintf('https://s3-img-gen.stats.ink/results/thumb-<w>x<h>/%s/%s.jpg', [
                rawurlencode(Yii::$app->language),
                rawurlencode($model->uuid),
            ]);
        }

        return null;
    }

    private static function isWin3(Battle3 $model): ?bool
    {
        return (($r = $model->result) !== null)
            ? $r->is_win
            : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function mode3(Battle3 $model): ?array
    {
        if (($lobby = $model->lobby) === null) {
            return null;
        }

        $am = TypeHelper::instanceOf(Yii::$app->assetManager, AssetManager::class);
        return [
            'icon' => match ($lobby->key) {
                'regular' => null,
                default => $am->getAssetUrl(
                    $am->getBundle(LobbyIconAsset::class),
                    vsprintf('%s.png', [
                        $lobby->key,
                    ]),
                ),
            },
            'key' => $lobby->key,
            'name' => Yii::t('app-lobby3', $lobby->name),
        ];
    }

    private static function summary3a(Battle3 $model): ?string
    {
        $map = $model->map;
        $result = $model->result;
        if ($map === null && $result === null) {
            return null;
        }

        $mapText = $map !== null ? Yii::t('app-map3', $map->name) : '?';
        $resultText = $result !== null ? Yii::t('app-results', $result->name) : '?';
        return vsprintf('%s @%s', [
            $resultText,
            $mapText,
        ]);
    }

    private static function summary3b(Battle3 $model): ?string
    {
        $lobby = $model->lobby;
        $rule = $model->rule;
        if ($lobby === null || $rule === null) {
            return null;
        }

        return match (true) {
            $lobby->key === 'event' && $model->event !== null => Yii::t('db/event3', (string)$model->event->name),
            $lobby->key === 'regular', $rule->key === 'nawabari' => Yii::t('app-rule3', (string)$rule->name),
            default => Yii::t('app-lobby3', $lobby->name),
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function rule3(Battle3 $model): ?array
    {
        if (($rule = $model->rule) === null) {
            return null;
        }

        $am = TypeHelper::instanceOf(Yii::$app->assetManager, AssetManager::class);
        return [
            'icon' => $am->getAssetUrl(
                $am->getBundle(RuleIconAsset::class),
                vsprintf('%s.png', [
                    $rule->key,
                ]),
            ),
            'key' => $rule->key,
            'name' => Yii::t('app-rule3', $rule->name),
        ];
    }

    private static function url3(Battle3 $model): string
    {
        return Url::to(
            ['show-v3/battle',
                'battle' => $model->uuid,
                'screen_name' => $model->user->screen_name,
            ],
            true,
        );
    }
}
