<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use DateTimeInterface;
use GuzzleHttp\Client as GuzzleHttpClient;
use Laminas\Feed\Reader\Entry\EntryInterface;
use Laminas\Feed\Reader\Http\ClientInterface as FeedReaderHttpClientInterface;
use Laminas\Feed\Reader\Http\Psr7ResponseDecorator;
use Laminas\Feed\Reader\Reader as FeedReader;
use Override;
use RuntimeException;
use TypeError;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\BlogEntry;
use jp3cki\uuid\NS as UuidNS;
use jp3cki\uuid\Uuid;
use yii\console\Controller;

use function count;
use function preg_match;
use function printf;
use function usort;

final class BlogFeedController extends Controller
{
    public function actionCrawl(): void
    {
        $transaction = Yii::$app->db->beginTransaction();
        $entries = $this->fetchFeed();
        foreach ($entries as $entry) {
            $this->processEntry($entry);
        }
        $transaction->commit();
    }

    /**
     * @return list<EntryInterface>
     */
    private function fetchFeed(): array
    {
        echo "Fetching feed...\n";
        FeedReader::setHttpClient(
            new class () implements FeedReaderHttpClientInterface {
                #[Override]
                public function get($uri): Psr7ResponseDecorator
                {
                    return new Psr7ResponseDecorator(
                        new GuzzleHttpClient()->request('GET', $uri),
                    );
                }
            },
        );
        $feed = FeedReader::import('https://blog.fetus.jp/category/website/stat-ink/feed');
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
