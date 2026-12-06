<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\jobs;

use Override;
use Yii;
use app\enums\S3ImgGenPrefetchType;
use app\models\Battle3;
use app\models\Salmon3;
use yii\base\BaseObject;
use yii\httpclient\Client as HttpClient;
use yii\httpclient\CurlTransport;
use yii\queue\JobInterface;
use yii\queue\Queue;

use function rawurlencode;
use function vsprintf;

final class S3ImgGenPrefetchJob extends BaseObject implements JobInterface
{
    use JobPriority;

    public string $uuid = '00000000-0000-0000-0000-000000000000';

    /**
     * A value of S3ImgGenPrefetchType; a string, as the jobs in the queue keep it across deploys
     */
    public string $type = S3ImgGenPrefetchType::Battle->value;

    /**
     * @inheritdoc
     * @param Queue $queue
     */
    #[Override]
    public function execute($queue): void
    {
        $type = S3ImgGenPrefetchType::tryFrom($this->type);
        if ($type === null) {
            Yii::warning("Unknown type of the job: {$this->type}", __METHOD__);
            return;
        }

        // The item may have been deleted since the job was queued
        $item = $this->findItem($type, $this->uuid);
        if ($item === null) {
            return;
        }

        $locales = [
            'ja-JP',

            'en-US',
            'en-GB',

            'de-DE',
            'fr-FR',
            'ko-KR',
            'pt-BR',
            'zh-CN',
            'zh-TW',
        ];

        foreach ($locales as $locale) {
            $url = $this->generateUrl($type, $item, $locale);
            if ($this->prefetch($url)) {
                echo "Prefetched: {$url}\n";
            } else {
                echo "Failed to prefetch: {$url}\n";
            }
        }
    }

    private function findItem(S3ImgGenPrefetchType $type, string $uuid): Battle3|Salmon3|null
    {
        return match ($type) {
            S3ImgGenPrefetchType::Battle => Battle3::find()
                ->andWhere([
                    'is_deleted' => false,
                    'uuid' => $uuid,
                ])
                ->limit(1)
                ->one(),

            S3ImgGenPrefetchType::Salmon => Salmon3::find()
                ->andWhere([
                    'is_deleted' => false,
                    'uuid' => $uuid,
                ])
                ->limit(1)
                ->one(),
        };
    }

    private function generateUrl(S3ImgGenPrefetchType $type, Battle3|Salmon3 $item, string $locale): string
    {
        return vsprintf('https://s3-img-gen.stats.ink/%s/%s/%s.jpg', [
            rawurlencode($type->urlPath()),
            rawurlencode($locale),
            rawurlencode($item->uuid),
        ]);
    }

    private function prefetch(string $url): bool
    {
        $client = Yii::createObject([
            'class' => HttpClient::class,
            'transport' => Yii::createObject(['class' => CurlTransport::class]),
        ]);
        $request = $client->createRequest()
            ->setOptions([
                'followLocation' => true,
                'maxRedirects' => 5,
            ])
            ->setMethod('get')
            ->setUrl($url);
        $request->headers->set('User-Agent', 'stat.ink prefetcher');
        return $request->send()->isOk;
    }
}
