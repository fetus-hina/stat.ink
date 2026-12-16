<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use RuntimeException;
use Yii;
use app\components\helpers\TypeHelper;
use app\enums\BlackoutMode;
use app\models\query\Battle2Query;
use app\models\traits\RoughCountTrait;
use app\models\traits\UserApiKeyTrait;
use app\models\traits\UserBlackoutTrait;
use app\models\traits\UserIconTrait;
use app\models\traits\UserIdentityTrait;
use app\models\traits\UserIntegrationTrait;
use app\models\traits\UserJsonExportTrait;
use app\models\traits\UserJsonTrait;
use app\models\traits\UserLoginTrait;
use app\models\traits\UserPasskeyTrait;
use app\models\traits\UserPasswordTrait;
use app\models\traits\UserSplatoon1Trait;
use app\models\traits\UserSplatoon2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;
use yii\web\IdentityInterface;

use function array_column;
use function is_int;
use function is_string;
use function preg_last_error_msg;
use function preg_replace;
use function trim;

/**
 * This is the model class for table "user".
 *
 * @property int $id
 * @property string $name
 * @property string $screen_name
 * @property string|null $password
 * @property string $api_key
 * @property-read string $join_at
 * @property-write string|ExpressionInterface $join_at
 * @property string|null $nnid
 * @property string|null $sw_friend_code
 * @property string|null $twitter
 * @property int|null $ikanakama
 * @property int|null $ikanakama2
 * @property int|null $env_id
 * @property string $blackout
 * @property string|null $blackout_list
 * @property int $default_language_id
 * @property int $region_id
 * @property int $link_mode_id
 * @property string|null $email
 * @property int|null $email_lang_id
 * @property bool $apikey_password_reset
 * @property bool $hide_data_on_toppage
 *
 * @property Battle[] $battles
 * @property Battle2[] $battle2s
 * @property Language $defaultLanguage
 * @property Environment|null $env
 * @property LoginWithDiscord|null $loginWithDiscord
 * @property LoginWithGoogle|null $loginWithGoogle
 * @property LoginWithTwitter|null $loginWithTwitter
 * @property OstatusRsa|null $ostatusRsa
 * @property Region $region
 * @property LinkMode $linkMode
 * @property Slack[] $slacks
 * @property UserIcon|null $userIcon
 * @property UserPasskeyUser|null $userPasskeyUser
 * @property UserPasswordRecoveryKey[] $userPasswordRecoveryKeys
 * @property UserStat|null $userStat
 * @property UserStat2|null $userStat2
 * @property UserWeapon[] $userWeapons
 * @property UserWeapon2[] $userWeapon2s
 * @property Weapon[] $weapons
 * @property-read Language|null $emailLang
 */
class User extends ActiveRecord implements IdentityInterface
{
    use RoughCountTrait;
    use UserApiKeyTrait;
    use UserBlackoutTrait;
    use UserIconTrait;
    use UserIdentityTrait;
    use UserIntegrationTrait;
    use UserJsonExportTrait;
    use UserJsonTrait;
    use UserLoginTrait;
    use UserPasskeyTrait;
    use UserPasswordTrait;
    use UserSplatoon1Trait;
    use UserSplatoon2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'user';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['name', 'screen_name', 'api_key', 'join_at'], 'required'],
            [['default_language_id', 'region_id', 'link_mode_id'], 'required'],
            [['join_at'], 'safe'],
            [['ikanakama', 'ikanakama2', 'env_id', 'default_language_id'], 'integer'],
            [['link_mode_id', 'email_lang_id'], 'integer'],
            [['name', 'screen_name', 'twitter'], 'string', 'max' => 15],
            [['password'], 'string', 'max' => 255],
            [['email'], 'string', 'max' => 254],
            [['api_key'], 'string', 'max' => 43],
            [['nnid'], 'string', 'min' => 6, 'max' => 16],
            [['nnid'], 'match', 'pattern' => '/^[a-zA-Z0-9._-]{6,16}$/'],
            [['sw_friend_code'], 'filter',
                'filter' => static function (mixed $v): mixed {
                    // The values other than strings and ints (null included) are left to the validators below
                    if (!is_string($v) && !is_int($v)) {
                        return $v;
                    }

                    $v = trim(preg_replace('/[^\d]+/', '', (string)$v)
                        ?? throw new RuntimeException(preg_last_error_msg()));
                    return $v !== '' ? $v : null;
                },
            ],
            [['sw_friend_code'], 'string', 'min' => 12, 'max' => 12],
            [['sw_friend_code'], 'match',
                'pattern' => '/^\d{12}$/',
            ],
            [['api_key'], 'unique'],
            [['screen_name'], 'unique'],
            [['screen_name', 'twitter'], 'match', 'pattern' => '/^[a-zA-Z0-9_]{1,15}$/'],
            [['blackout'], 'default', 'value' => BlackoutMode::No->value],
            [['blackout_list'], 'default', 'value' => BlackoutMode::NotFriend->value],
            [['apikey_password_reset', 'hide_data_on_toppage'], 'boolean'],
            [['blackout', 'blackout_list'], 'in',
                'range' => array_column(BlackoutMode::cases(), 'value'),
            ],
            [['email'], 'email',
                'allowName' => false,
                'checkDNS' => true,
                'enableIDN' => false,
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
            [['email_lang_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Language::class,
                'targetAttribute' => ['email_lang_id' => 'id'],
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
            'default_language_id' => Yii::t('app-user', 'Language (used for OStatus)'),
            'region_id' => Yii::t('app-user', 'Region (used for Splatfest)'),
            'link_mode_id' => Yii::t('app-user', 'Link from other user\'s results'),
            'email' => Yii::t('app', 'Email'),
            'email_lang_id' => Yii::t('app-user', 'Email Language'),
            'apikey_password_reset' => 'Apikey Password Reset',
            'hide_data_on_toppage' => Yii::t('app-user', 'Hide your data on the top page'),
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['user_id' => 'id']);
    }

    public function getBattle2s(): Battle2Query
    {
        return TypeHelper::instanceOf(
            $this->hasMany(Battle2::class, ['user_id' => 'id']),
            Battle2Query::class,
        );
    }

    /**
     * @return ActiveQuery<LoginWithDiscord>
     */
    public function getLoginWithDiscord(): ActiveQuery
    {
        return $this->hasOne(LoginWithDiscord::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<LoginWithGoogle>
     */
    public function getLoginWithGoogle(): ActiveQuery
    {
        return $this->hasOne(LoginWithGoogle::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<LoginWithTwitter>
     */
    public function getLoginWithTwitter(): ActiveQuery
    {
        return $this->hasOne(LoginWithTwitter::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Slack>
     */
    public function getSlacks(): ActiveQuery
    {
        return $this->hasMany(Slack::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Environment>
     */
    public function getEnv(): ActiveQuery
    {
        return $this->hasOne(Environment::class, ['id' => 'env_id']);
    }

    /**
     * @return ActiveQuery<Language>
     */
    public function getDefaultLanguage(): ActiveQuery
    {
        return $this->hasOne(Language::class, ['id' => 'default_language_id']);
    }

    /**
     * @return ActiveQuery<LinkMode>
     */
    public function getLinkMode(): ActiveQuery
    {
        return $this->hasOne(LinkMode::class, ['id' => 'link_mode_id']);
    }

    /**
     * @return ActiveQuery<Region>
     */
    public function getRegion(): ActiveQuery
    {
        return $this->hasOne(Region::class, ['id' => 'region_id']);
    }

    /**
     * @return ActiveQuery<UserIcon>
     */
    public function getUserIcon(): ActiveQuery
    {
        return $this->hasOne(UserIcon::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserStat>
     */
    public function getUserStat(): ActiveQuery
    {
        return $this->hasOne(UserStat::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserStat2>
     */
    public function getUserStat2(): ActiveQuery
    {
        return $this->hasOne(UserStat2::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserWeapon>
     */
    public function getUserWeapons(): ActiveQuery
    {
        return $this->hasMany(UserWeapon::class, ['user_id' => 'id'])
            ->with(['weapon']);
    }

    /**
     * @return ActiveQuery<UserWeapon2>
     */
    public function getUserWeapon2s(): ActiveQuery
    {
        return $this->hasMany(UserWeapon2::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(Weapon::class, ['id' => 'weapon_id'])->viaTable('user_weapon', ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<OstatusRsa>
     */
    public function getOstatusRsa(): ActiveQuery
    {
        return $this->hasOne(OstatusRsa::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserPasskeyUser>
     */
    public function getUserPasskeyUser(): ActiveQuery
    {
        return $this->hasOne(UserPasskeyUser::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserPasswordRecoveryKey>
     */
    public function getUserPasswordRecoveryKeys(): ActiveQuery
    {
        return $this->hasMany(UserPasswordRecoveryKey::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Language>
     */
    public function getEmailLang(): ActiveQuery
    {
        return $this->hasOne(Language::class, ['id' => 'email_lang_id']);
    }
}
