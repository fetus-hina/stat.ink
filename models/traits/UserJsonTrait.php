<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeImmutable;
use DateTimeZone;
use WeakMap;
use app\attributes\InjectTo;
use app\components\helpers\DateTimeFormatter;
use app\models\SalmonStats2;
use app\models\User;
use app\models\openapi\Util;
use yii\helpers\Url;

use function implode;
use function sprintf;
use function substr;

use const SORT_DESC;

/**
 * Represents the users in the API responses
 */
#[InjectTo([User::class])]
trait UserJsonTrait
{
    use Util;

    /**
     * The latest Salmon Run stats of the users, false for a user without them
     *
     * They are held for the lifetime of the instance, so that a long-running process neither keeps
     * them for every user nor returns the stats of the past. A user without them has false, as
     * WeakMap takes an entry of null as missing.
     *
     * @var WeakMap<self, SalmonStats2|false>|null
     */
    private static ?WeakMap $latestSalmonStats = null;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'screen_name' => $this->screen_name,
            'url' => Url::to(['show-user/profile', 'screen_name' => $this->screen_name], true),
            'join_at' => DateTimeFormatter::dateTimeToJsonTime(
                new DateTimeImmutable($this->join_at),
                new DateTimeZone('Etc/UTC'),
            ),
            'profile' => $this->toProfileJsonArray(),
            'stat' => $this->userStat !== null ? $this->userStat->toJsonArray() : null,
            'stats' => [
                'v1' => $this->userStat !== null ? $this->userStat->toJsonArray() : null,
                'v2' => $this->userStat2 !== null ? $this->userStat2->toJsonArray() : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toSalmonJsonArray(): array
    {
        self::$latestSalmonStats ??= new WeakMap();
        if (!isset(self::$latestSalmonStats[$this])) {
            self::$latestSalmonStats[$this] = SalmonStats2::find()
                ->andWhere(['user_id' => $this->id])
                ->orderBy(['as_of' => SORT_DESC])
                ->limit(1)
                ->one() ?? false;
        }
        $stats = self::$latestSalmonStats[$this];
        if ($stats === false) {
            $stats = null;
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'screen_name' => $this->screen_name,
            'url' => Url::to(['show-user/profile',
                'screen_name' => $this->screen_name,
            ], true),
            'salmon_url' => Url::to(['salmon/index',
                'screen_name' => $this->screen_name,
            ], true),
            'battle_url' => Url::to(['show-v2/user',
                'screen_name' => $this->screen_name,
            ], true),
            'join_at' => DateTimeFormatter::dateTimeToJsonTime(
                new DateTimeImmutable($this->join_at),
                new DateTimeZone('Etc/UTC'),
            ),
            'profile' => $this->toProfileJsonArray(),
            'stats' => $stats !== null ? $stats->toJsonArray() : null,
        ];
    }

    /**
     * Returns the profile of the user, with null for the items not filled
     *
     * @return array{
     *   nnid: string|null,
     *   friend_code: string|null,
     *   twitter: string|null,
     *   ikanakama: null,
     *   ikanakama2: string|null,
     *   environment: string|null,
     * }
     */
    public function toProfileJsonArray(): array
    {
        return [
            'nnid' => (string)$this->nnid !== '' ? $this->nnid : null,
            'friend_code' => (string)$this->sw_friend_code !== ''
                ? implode('-', [
                    'SW',
                    substr((string)$this->sw_friend_code, 0, 4),
                    substr((string)$this->sw_friend_code, 4, 4),
                    substr((string)$this->sw_friend_code, 8, 4),
                ])
                : null,
            'twitter' => (string)$this->twitter !== '' ? $this->twitter : null,
            'ikanakama' => null,
            'ikanakama2' => $this->ikanakama2 !== null && $this->ikanakama2 !== 0
                ? sprintf('https://ikanakama.ink/users/%d', $this->ikanakama2)
                : null,
            'environment' => $this->env !== null ? $this->env->text : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [];
    }

    /**
     * @return array<mixed>
     */
    public static function openapiExample(): array
    {
        return [];
    }
}
