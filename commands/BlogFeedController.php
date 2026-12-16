<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use DateTimeInterface;
use Laminas\Feed\Reader\Entry\EntryInterface;
use Laminas\Feed\Reader\Reader as FeedReader;
use RuntimeException;
use TypeError;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\BlogEntry;
use jp3cki\uuid\NS as UuidNS;
use jp3cki\uuid\Uuid;
use yii\console\Controller;
use yii\httpclient\Client as HttpClient;
use yii\httpclient\CurlTransport;

use function count;
use function preg_match;
use function printf;
use function sprintf;
use function usort;

final class BlogFeedController extends Controller
{
    public function actionCrawl(): void
    {
        Yii::$app->db->transaction(function (): void {
            foreach ($this->fetchFeed() as $entry) {
                $this->processEntry($entry);
            }
        });
    }

    /**
     * @return list<EntryInterface>
     */
    private function fetchFeed(): array
    {
        echo "Fetching feed...\n";
        $client = Yii::createObject([
            'class' => HttpClient::class,
            'transport' => Yii::createObject(['class' => CurlTransport::class]),
        ]);
        $response = $client->createRequest()
            ->setOptions([
                'timeout' => 30,
                'userAgent' => sprintf(
                    'stat.ink/%s (+https://github.com/fetus-hina/stat.ink)',
                    Yii::$app->version,
                ),
                'followLocation' => true,
                'maxRedirects' => 5,
            ])
            ->setMethod('GET')
            ->setUrl('https://blog.fetus.jp/category/website/stat-ink/feed')
            ->send();
        if (!$response->isOk) {
            throw new RuntimeException(sprintf('Could not fetch the feed, HTTP %s', $response->statusCode));
        }
        $feed = FeedReader::importString($response->content);
        echo "done.\n";
        $ret = [];
        foreach ($feed as $entry) {
            if ($entry->getDateCreated() === null) {
                continue;
            }
            $ret[] = $entry;
        }
        usort(
            $ret,
            static fn ($a, $b): int => ($a->getDateCreated()?->getTimestamp() ?? 0)
                <=> ($b->getDateCreated()?->getTimestamp() ?? 0),
        );
        printf("%d entries\n", count($ret));

        return $ret;
    }

    private function processEntry(EntryInterface $entry): void
    {
        // The interface declares string, but the readers return null when the value is missing
        $id = TypeHelper::stringOrNull($entry->getId()) ?? TypeHelper::stringOrNull($entry->getLink());
        if (TypeHelper::isBlank($id)) {
            return;
        }
        $uuid = TypeHelper::string(
            Uuid::v5(
                self::isValidUrl($id) ? UuidNs::url() : 'd0ec81fc-c8e6-11e5-a890-9ca3ba01e1f8',
                $id,
            ),
        );
        $link = $entry->getLink();
        if (!self::isValidUrl($link)) {
            return;
        }

        if (BlogEntry::find()->andWhere(['uuid' => $uuid])->exists()) {
            return;
        }

        $model = new BlogEntry();
        $model->attributes = [
            'uuid' => $uuid,
            'url' => $link,
            'title' => $entry->getTitle(),
            // fetchFeed() drops the entries without a date
            'at' => TypeHelper::instanceOf($entry->getDateCreated(), DateTimeInterface::class)
                ->format('Y-m-d\TH:i:sP'),
        ];
        if (!$model->save()) {
            echo "Could not create new blog entry\n";
            throw new RuntimeException('Could not create new blog entry');
        }
        echo "Registered new blog entry\n";
        printf("  #%d, %s %s\n", $model->id, $model->url, $model->title);
    }

    private static function isValidUrl(mixed $url): bool
    {
        try {
            $url = TypeHelper::url($url);
            return (bool)preg_match('#\Ahttps?://#i', $url);
        } catch (TypeError) {
            return false;
        }
    }
}
