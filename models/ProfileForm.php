<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use yii\base\Model;

use function is_scalar;
use function trim;

use const SORT_ASC;

/**
 * @property-read array<int|string, string> $linkModes
 */
final class ProfileForm extends Model
{
    /**
     * @var string|null
     */
    public mixed $name = null;
    /**
     * @var string|null
     */
    public mixed $nnid = null;
    /**
     * @var string|null
     */
    public mixed $sw_friend_code = null;
    /**
     * @var string|null
     */
    public mixed $twitter = null;
    /**
     * @var int|string|null
     */
    public mixed $ikanakama = null;
    /**
     * @var int|string|null
     */
    public mixed $ikanakama2 = null;
    /**
     * @var string|null
     */
    public mixed $env = null;
    /**
     * @var string|null
     */
    public mixed $blackout = null;
    /**
     * @var string|null
     */
    public mixed $blackout_list = null;
    /**
     * @var int|string|null
     */
    public mixed $default_language_id = null;
    /**
     * @var int|string|null
     */
    public mixed $region_id = null;
    /**
     * @var int|string|null
     */
    public mixed $link_mode_id = null;
    /**
     * @var bool|int|string|null
     */
    public mixed $hide_data_on_toppage = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['name', 'nnid', 'twitter', 'ikanakama', 'ikanakama2', 'env'], 'filter',
                'filter' => static function (mixed $value): mixed {
                    // The values other than scalars (an array, for example) are left to the validators
                    if (!is_scalar($value) && $value !== null) {
                        return $value;
                    }

                    $value = trim((string)$value);
                    return $value === '' ? null : $value;
                },
            ],
            [['name', 'blackout', 'blackout_list', 'default_language_id', 'region_id'], 'required'],
            [['link_mode_id'], 'required'],
            [['name'], 'string', 'max' => 15],
            [['nnid'], 'string', 'min' => 6, 'max' => 16],
            [['nnid'], 'match', 'pattern' => '/^[a-zA-Z0-9._-]+$/'],
            [['sw_friend_code'], 'string', 'min' => 12, 'max' => 17],
            [['sw_friend_code'], 'trim'],
            [['sw_friend_code'], 'match',
                'pattern' => '/^(?:SW-?)?\d{4}-?\d{4}-?\d{4}$/i',
            ],
            [['twitter'], 'string', 'max' => 15],
            [['twitter'], 'match', 'pattern' => '/^[a-zA-Z0-9_]+$/'],
            [['ikanakama', 'ikanakama2'], 'integer', 'min' => 1],
            [['env'], 'string'],
            [['blackout', 'blackout_list'], 'in',
                'range' => [
                    User::BLACKOUT_NOT_BLACKOUT,
                    User::BLACKOUT_NOT_PRIVATE,
                    User::BLACKOUT_NOT_FRIEND,
                    User::BLACKOUT_ALWAYS,
                ],
            ],
            [['hide_data_on_toppage'], 'boolean'],
            [['default_language_id', 'region_id', 'link_mode_id'], 'integer', 'min' => 1],
            // The IDs are INTEGER columns, out of which saving and the exist validators make a database
            // error. The upper bound is another rule, which is skipped after an error of the rules above, as
            // NumberValidator also compares a value that is not a number with it. The exist validators come
            // after it.
            [['ikanakama', 'ikanakama2', 'default_language_id', 'region_id', 'link_mode_id'], 'integer',
                'max' => 0x7fffffff,
            ],
            [['default_language_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Language::class,
                'targetAttribute' => ['default_language_id' => 'id'],
            ],
            [['region_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Region::class,
                'targetAttribute' => ['region_id' => 'id'],
            ],
            [['link_mode_id'], 'exist', 'skipOnError' => true,
                'targetClass' => LinkMode::class,
                'targetAttribute' => ['link_mode_id' => 'id'],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'name' => Yii::t('app-user', 'Name (for display)'),
            'nnid' => Yii::t('app', 'Nintendo Network ID'),
            'sw_friend_code' => Yii::t('app-user', 'Friend Code (Switch)'),
            'twitter' => Yii::t('app-user', 'Twitter @name'),
            'ikanakama' => Yii::t('app-user', 'Ika-Nakama User ID'),
            'ikanakama2' => Yii::t('app-user', 'Ika-Nakama User ID'),
            'env' => Yii::t('app-user', 'Capture Environment'),
            'blackout' => Yii::t('app-user', 'Black out other players from the result image'),
            'blackout_list' => Yii::t('app-user', 'Black out other players from the details list'),
            'default_language_id' => Yii::t('app-user', 'Language (used for OStatus)'),
            'region_id' => Yii::t('app-user', 'Region (used for Splatfest)'),
            'link_mode_id' => Yii::t('app-user', 'Link from other user\'s results'),
            'hide_data_on_toppage' => Yii::t('app-user', 'Hide your data on the top page'),
        ];
    }

    /**
     * @return array<int|string, string>
     */
    public function getLinkModes(): array
    {
        $results = [];
        foreach (LinkMode::find()->orderBy(['rank' => SORT_ASC])->all() as $mode) {
            $results[$mode->id] = Yii::t('app-user', $mode->name);
        }

        return $results;
    }
}
