<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use RuntimeException;
use Yii;
use app\attributes\ExternalLabels;
use app\attributes\ExternalRules;
use app\attributes\InjectTo;
use app\models\User;

use function is_int;
use function is_string;
use function preg_last_error_msg;
use function preg_replace;
use function trim;

/**
 * The rules and labels of the profile of a user
 */
#[InjectTo([User::class])]
#[ExternalRules(ExternalRules::PREPEND, 'normalizeRules')]
#[ExternalRules(ExternalRules::APPEND, 'formatRules')]
#[ExternalLabels(ExternalLabels::MERGE, 'translatedLabels')]
trait UserTrait
{
    /**
     * Takes the friend code with separators, such as "SW-1234-5678-9012"
     *
     * @return list<array<mixed>>
     */
    private function normalizeRules(): array
    {
        return [
            [['sw_friend_code'], 'filter',
                'filter' => static function (mixed $v): mixed {
                    // The values other than strings and ints (null included) are left to the validators
                    if (!is_string($v) && !is_int($v)) {
                        return $v;
                    }

                    $v = trim(preg_replace('/[^\d]+/', '', (string)$v)
                        ?? throw new RuntimeException(preg_last_error_msg()));
                    return $v !== '' ? $v : null;
                },
            ],
        ];
    }

    /**
     * @return list<array<mixed>>
     */
    private function formatRules(): array
    {
        return [
            [['nnid'], 'string', 'min' => 6],
            [['nnid'], 'match', 'pattern' => '/^[a-zA-Z0-9._-]{6,16}$/'],
            [['sw_friend_code'], 'string', 'min' => 12],
            [['sw_friend_code'], 'match', 'pattern' => '/^\d{12}$/'],
            [['screen_name', 'twitter'], 'match', 'pattern' => '/^[a-zA-Z0-9_]{1,15}$/'],
            [['email'], 'email',
                'allowName' => false,
                'checkDNS' => true,
                'enableIDN' => false,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function translatedLabels(): array
    {
        return [
            'id' => Yii::t('app', 'Internal ID'),
            'name' => Yii::t('app-user', 'User Name'),
            'screen_name' => Yii::t('app-user', 'Login Name'),
            'password' => Yii::t('app', 'Password'),
            'api_key' => Yii::t('app', 'API Token'),
            'join_at' => Yii::t('app-user', 'Join At'),
            'nnid' => Yii::t('app', 'Nintendo Network ID'),
            'sw_friend_code' => Yii::t('app-user', 'Friend Code (Switch)'),
            'twitter' => Yii::t('app-user', 'Twitter @name'),
            'ikanakama' => Yii::t('app-user', 'Ika-Nakama User ID'),
            'ikanakama2' => Yii::t('app-user', 'Ika-Nakama User ID'),
            'env_id' => Yii::t('app-user', 'Capture Environment'),
            'blackout' => Yii::t('app-user', 'Black out other players from the result image'),
            'blackout_list' => Yii::t('app-user', 'Black out other players on details view'),
            'region_id' => Yii::t('app-user', 'Region (used for Splatfest)'),
            'link_mode_id' => Yii::t('app-user', 'Link from other user\'s results'),
            'email' => Yii::t('app', 'Email'),
            'email_lang_id' => Yii::t('app-user', 'Email Language'),
            'hide_data_on_toppage' => Yii::t('app-user', 'Hide your data on the top page'),
        ];
    }
}
