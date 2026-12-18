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
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\models\BlogEntry;
use yii\web\ViewAction;

final class BlogEntryAction extends ViewAction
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

        $results = [];
        foreach (BlogEntry::find()->latest()->limit(3)->all() as $entry) {
            $at = new DateTimeImmutable($entry->at)->setTimezone($tz);
            $results[] = [
                'id' => $entry->uuid,
                'title' => $entry->title,
                'url' => $entry->url,
                'at' => [
                    ...DateTimeFormatter::dateTimeToJsonTime($at, $tz)->jsonSerialize(),
                    'natural' => $f->asDatetime($at, 'medium'),
                    'relative' => $f->asRelativeTime($at, $now),
                ],
            ];
        }

        return $results;
    }
}
