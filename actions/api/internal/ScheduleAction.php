<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\internal;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Yii;
use app\actions\api\internal\schedule\Splatoon2;
use app\actions\api\internal\schedule\Splatoon3;
use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\DateTimeHelper;
use yii\base\Action;

final class ScheduleAction extends Action
{
    use Splatoon2;
    use Splatoon3;

    private DateTimeImmutable $now;
    private int $currentPeriod;

    #[Override]
    public function init(): void
    {
        parent::init();

        $t = DateTimeHelper::requestTime();
        $this->now = new DateTimeImmutable()
            ->setTimestamp($t)
            ->setTimezone(new DateTimeZone('Etc/UTC'));
        $this->currentPeriod = BattleHelper::calcPeriod2($t);
    }

    /**
     * @return array<string, mixed>
     */
    public function run(): array
    {
        $response = Yii::$app->getResponse();
        $response->format = YII_ENV_PROD ? 'compact-json' : 'json';

        return [
            'time' => $this->now->getTimestamp(),
            'locale' => [
                'locale' => Yii::$app->language,
                'timezone' => Yii::$app->timeZone,
                'calendar' => Yii::$app->localeCalendar,
            ],
            'sources' => $this->getSources(),
            'games' => $this->getGames(),
            'splatoon2' => $this->getSplatoon2(),
            'splatoon3' => $this->getSplatoon3(),
            'translations' => $this->getTranslations(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function getTranslations(): array
    {
        return [
            'current_time' => Yii::t('app-api', 'Current Time:'),
            'heading' => Yii::t('app', 'Schedule'),
            'salmon_open' => Yii::t('app-salmon2', 'Open!'),
            'source' => Yii::t('app', 'Source: {source}'),
        ];
    }

    /**
     * @return array<string, array{url: string, name: string}>
     */
    private function getSources(): array
    {
        return [
            's2ink' => [
                'url' => 'https://splatoon2.ink/',
                'name' => 'Splatoon2.ink',
            ],
            's3ink' => [
                'url' => 'https://splatoon3.ink/',
                'name' => 'Splatoon3.ink',
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function getGames(): array
    {
        return [
            'splatoon1' => [
                'name' => Yii::t('app', 'Splatoon'),
                'icon' => null,
            ],
            'splatoon2' => [
                'name' => Yii::t('app', 'Splatoon 2'),
                'icon' => null,
            ],
            'splatoon3' => [
                'name' => Yii::t('app', 'Splatoon 3'),
                'icon' => null,
            ],
        ];
    }
}
