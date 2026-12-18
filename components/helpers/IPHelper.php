<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use GeoIp2\Record\AbstractNamedRecord;
use Yii;
use yii\helpers\ArrayHelper;
use yii\web\Request as WebRequest;

use function array_column;
use function array_map;
use function array_merge;
use function dns_get_record;
use function filter_var;
use function gethostbyaddr;
use function implode;
use function in_array;

use const DNS_A;
use const DNS_AAAA;
use const FILTER_VALIDATE_IP;

final class IPHelper
{
    public static function getLocationByIP(
        ?string $ipAddr = null,
        ?string $language = null,
    ): ?string {
        $ipAddr = TypeHelper::nonEmptyStringOrNull($ipAddr) ?? static::getCurrentIP();
        if ($ipAddr === null) {
            return null;
        }

        $geoIP = Yii::$app->geoip;
        $geoLang = $geoIP->getLang($language);
        $get = static fn (AbstractNamedRecord $obj): ?string => TypeHelper::stringOrNull(
            $obj->names[$geoLang] ?? null,
        ) ?? $obj->name;

        $city = $geoIP->city($ipAddr);
        if ($city === null) {
            return null;
        }

        $info = ArrayHelper::withoutBlanks([
            $get($city->city),
            $get($city->mostSpecificSubdivision),
            $get($city->country),
        ]);
        if ($info === []) {
            return null;
        }

        return implode(', ', $info);
    }

    public static function reverseLookup(?string $ipAddr): ?string
    {
        $ipAddr = TypeHelper::nonEmptyStringOrNull($ipAddr) ?? static::getCurrentIP();
        if ($ipAddr === null) {
            return null;
        }

        // gethostbyaddr() warns about a value that is not an IP address
        if (filter_var($ipAddr, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $hostName = gethostbyaddr($ipAddr);
        if (TypeHelper::isBlank($hostName)) {
            return null;
        }

        $ipAddrList = static::queryIpAddressListByName($hostName);
        if (!in_array($ipAddr, $ipAddrList, true)) {
            return null;
        }

        return $hostName;
    }

    // gethostbynamel for both ipv4 and ipv6

    /**
     * @return string[]
     */
    protected static function queryIpAddressListByName(string $hostName): array
    {
        $tasks = [
            [ DNS_A, 'ip' ],
            [ DNS_AAAA, 'ipv6' ],
        ];
        $results = [];
        foreach ($tasks as $task) {
            // phpcs:ignore Generic.PHP.NoSilencedErrors -- a failed DNS query warns; the result tells it
            if (($records = @dns_get_record($hostName, $task[0])) !== false) {
                $results = array_merge(
                    $results,
                    array_map(TypeHelper::string(...), array_column($records, $task[1])),
                );
            }
        }

        return $results;
    }

    /**
     * The port of the other end of the connection
     *
     * Behind a reverse proxy such as Cloudflare, this is the port of the proxy, not of the client.
     */
    public static function getRemotePort(): ?int
    {
        // yii\web\Request has no accessor for it
        return TypeHelper::intOrNull($_SERVER['REMOTE_PORT'] ?? null);
    }

    protected static function getCurrentIP(): ?string
    {
        $request = Yii::$app->getRequest();
        if (!$request instanceof WebRequest) {
            return null;
        }

        $ipAddr = $request->getUserIP();
        return TypeHelper::nonEmptyStringOrNull($ipAddr);
    }
}
