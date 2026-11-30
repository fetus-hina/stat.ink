<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\internal;

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Override;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\models\BlogEntry;
use yii\helpers\ArrayHelper;
use yii\web\ViewAction;

class BlogEntryAction extends ViewAction
{
    /**
     * @return array<int, array<string, mixed>>
     */
    #[Override]
    public function run(): array
    {
        $response = Yii::$app->getResponse();
        $response->format = 'compact-json';

        $f = Yii::$app->formatter;
        $now = DateTimeHelper::requestTime();
        $tz = new DateTimeZone('Etc/UTC');

        return ArrayHelper::getColumn(
            BlogEntry::find()->latest()->limit(3)->all(),
            function (BlogEntry $entry) use ($f, $now, $tz): array {
                $at = new DateTimeImmutable($entry->at)->setTimezone($tz);

                return [
                    'id' => $entry->uuid,
                    'title' => $entry->title,
                    'url' => $entry->url,
                    'at' => [
                        'time' => $at->getTimestamp(),
                        'iso8601' => $at->format(DateTime::ATOM),
                        'natural' => $f->asDatetime($at, 'medium'),
                        'relative' => $f->asRelativeTime($at, $now),
                    ],
                ];
            },
        );
    }
}
