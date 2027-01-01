<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use League\OAuth1\Client\Credentials\TokenCredentials;
use League\OAuth1\Client\Server\Twitter as TwitterServer;
use RuntimeException;
use Yii;
use yii\helpers\Json;
use yii\httpclient\Client as HttpClient;
use yii\httpclient\CurlTransport;

use function array_map;
use function is_array;
use function sprintf;

/**
 * The authenticated user of the Twitter (X) API v2
 */
final class TwitterV2User
{
    private const string USERS_ME_URL = 'https://api.twitter.com/2/users/me';

    /**
     * Fetches the user of the token credentials
     *
     * Returns null when the response has no user ID.
     *
     * @return array{id: int, username: string|null, name: string|null}|null
     * @throws RuntimeException if the API does not respond with a success
     */
    public static function fetch(TwitterServer $twitter, TokenCredentials $tokenCredentials): ?array
    {
        $url = self::USERS_ME_URL;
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
            ])
            ->setMethod('GET')
            ->setUrl($url)
            ->setHeaders(array_map(
                TypeHelper::string(...),
                $twitter->getHeaders($tokenCredentials, 'GET', $url),
            ))
            ->send();
        if (!$response->isOk) {
            throw new RuntimeException(
                sprintf('The Twitter API responded with HTTP %s', $response->statusCode),
            );
        }

        return self::fromResponse(Json::decode($response->content));
    }

    /**
     * Reads the user from the decoded JSON of the API
     *
     * Returns null when the response has no user ID.
     *
     * @return array{id: int, username: string|null, name: string|null}|null
     */
    public static function fromResponse(mixed $json): ?array
    {
        $data = is_array($json) ? ($json['data'] ?? null) : null;
        if (!is_array($data)) {
            return null;
        }

        // The ID comes as a string; the column is an integer
        $id = TypeHelper::intOrNull($data['id'] ?? null);
        if ($id === null) {
            return null;
        }

        return [
            'id' => $id,
            'username' => TypeHelper::stringOrNull($data['username'] ?? null),
            'name' => TypeHelper::stringOrNull($data['name'] ?? null),
        ];
    }
}
