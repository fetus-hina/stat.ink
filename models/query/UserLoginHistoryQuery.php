<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\query;

use app\models\UserLoginHistory;
use yii\db\ActiveQuery;
use yii\db\Expression;

use function implode;
use function sprintf;

/**
 * @extends ActiveQuery<UserLoginHistory>
 */
final class UserLoginHistoryQuery extends ActiveQuery
{
    /**
     * Selects remote_addr_masked, the remote address masked to /24 (IPv4) or /64 (IPv6), with the columns
     */
    public function withMaskedRemoteAddr(): self
    {
        $column = UserLoginHistory::getDb()->quoteColumnName('remote_addr');
        $mask = static fn (int $ipVer, int $maskLen): string => sprintf(
            'WHEN %d THEN host(set_masklen(%s::cidr, %d))',
            $ipVer,
            $column,
            $maskLen,
        );

        return $this->select([
            '{{user_login_history}}.*',
            'remote_addr_masked' => new Expression(sprintf(
                'CASE family(%s) %s END',
                $column,
                implode(' ', [
                    $mask(4, 24),
                    $mask(6, 64),
                    'ELSE NULL',
                ]),
            )),
        ]);
    }
}
