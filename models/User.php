<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use DateTimeZone;
use LogicException;
use NoDiscard;
use Override;
use RuntimeException;
use SensitiveParameter;
use Throwable;
use WeakMap;
use Yii;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\Password;
use app\components\helpers\TypeHelper;
use app\components\helpers\UserNotifier;
use app\enums\BlackoutMode;
use app\models\query\Battle2Query;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Exception as DbException;
use yii\db\ExpressionInterface;
use yii\db\Query;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\IdentityInterface;

use function array_column;
use function base64_encode;
use function file_exists;
use function filemtime;
use function filesize;
use function filter_var;
use function hash_hmac;
use function implode;
use function is_int;
use function is_string;
use function preg_last_error_msg;
use function preg_replace;
use function random_bytes;
use function rawurlencode;
use function rtrim;
use function sprintf;
use function strtr;
use function substr;
use function trim;
use function vsprintf;

use const FILTER_VALIDATE_INT;
use const SORT_ASC;
use const SORT_DESC;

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
 * @property UserPasskey[] $userPasskeys
 * @property UserPasskeyUser|null $userPasskeyUser
 * @property UserPasswordRecoveryKey[] $userPasswordRecoveryKeys
 * @property UserStat|null $userStat
 * @property UserStat2|null $userStat2
 * @property UserWeapon[] $userWeapons
 * @property UserWeapon2[] $userWeapon2s
 * @property Weapon[] $weapons
 * @property-read string $identiconHash
 * @property-read Language|null $emailLang
 * @property-read Region2 $guessedSplatfest2Region
 * @property-read bool $isSlackIntegrated
 * @property-read string $jdenticonPngUrl
 * @property-read Battle|null $latestBattle
 * @property-read string $iconUrl
 * @property-read bool $isUserJsonReady
 * @property-read string $jdenticonUrl
 * @property-read Weapon|null $mainWeapon
 * @property-read BlackoutMode $blackoutMode
 * @property-read BlackoutMode $blackoutListMode
 */
class User extends ActiveRecord implements IdentityInterface
{
    use openapi\Util;

    /**
     * The auth keys issued by getAuthKey(), held outside the instance so that the raw key is not serialized
     *
     * @var WeakMap<self, string>|null
     */
    private static ?WeakMap $issuedAuthKeys = null;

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

    #[Override]
    public static function tableName(): string
    {
        return 'user';
    }

    public static function getRoughCount(): ?int
    {
        try {
            $count = filter_var(
                new Query()
                    ->select('[[last_value]]')
                    ->from('{{user_id_seq}}')
                    ->scalar(),
                FILTER_VALIDATE_INT,
            );
            if (is_int($count)) {
                return $count;
            }
        } catch (Throwable $e) {
        }

        return null;
    }

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->on(ActiveRecord::EVENT_BEFORE_VALIDATE, function ($event): void {
            if (TypeHelper::isBlank($this->api_key)) {
                $this->api_key = self::generateNewApiKey();
            }
        });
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

    public function getIsSlackIntegrated(): bool
    {
        return Slack::find()
            ->andWhere([
                'user_id' => $this->id,
                'suspended' => false,
            ])
            ->exists();
    }

    public function getIsOstatusIntegrated(): bool
    {
        return false;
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
     * @return ActiveQuery<Weapon>
     */
    public function getMainWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'weapon_id'])
            ->viaTable('user_weapon', ['user_id' => 'id'], static function (ActiveQuery $query): void {
                $query->orderBy('{{user_weapon}}.[[count]] DESC')->limit(1);
            });
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getSalmonResults(): ActiveQuery
    {
        return $this->hasMany(Salmon2::class, ['user_id' => 'id'])
            ->orderBy(['id' => SORT_DESC]);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getLatestBattle(): ActiveQuery
    {
        return $this->hasOne(Battle::class, ['user_id' => 'id'])
            ->orderBy('{{battle}}.[[id]] DESC')
            ->limit(1);
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getLatestBattleResultImage(): ActiveQuery
    {
        return $this
            ->hasOne(BattleImage::class, ['battle_id' => 'id'])
            ->viaTable('battle', ['user_id' => 'id'], static function (ActiveQuery $query): void {
                $query->innerJoin(
                    'battle_image',
                    'battle.id = battle_image.battle_id AND battle_image.type_id = :type',
                    [':type' => BattleImageType::ID_RESULT],
                );
                $query->orderBy('{{battle}}.[[id]] DESC');
                $query->limit(1);
            })
            ->andWhere(['battle_image.type_id' => BattleImageType::ID_RESULT]);
    }

    /**
     * @return ActiveQuery<OstatusRsa>
     */
    public function getOstatusRsa(): ActiveQuery
    {
        return $this->hasOne(OstatusRsa::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserLoginHistory>
     */
    public function getLoginHistories(): ActiveQuery
    {
        return $this->hasMany(UserLoginHistory::class, ['user_id' => 'id'])
            ->orderBy(['id' => SORT_DESC]);
    }

    /**
     * @return ActiveQuery<UserPasskeyUser>
     */
    public function getUserPasskeyUser(): ActiveQuery
    {
        return $this->hasOne(UserPasskeyUser::class, ['user_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserPasskey>
     */
    public function getUserPasskeys(): ActiveQuery
    {
        return $this->hasMany(UserPasskey::class, ['user_id' => 'user_id'])
            ->via('userPasskeyUser');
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

    public static function generateNewApiKey(): string
    {
        while (true) {
            $key = random_bytes(256 / 8);
            $key = rtrim(base64_encode($key), '=');
            $key = strtr($key, '+/', '_-');
            if (!self::find()->where(['[[api_key]]' => $key])->exists()) {
                return $key;
            }
        }
    }

    /**
     * For IdentityInterface
     */
    #[Override]
    public static function findIdentity($id): ?static
    {
        return static::findOne(['id' => (int)$id]);
    }

    /**
     * For IdentityInterface
     */
    #[Override]
    public static function findIdentityByAccessToken(#[SensitiveParameter] $token, $type = null): ?static
    {
        return static::findOne(['api_key' => trim(TypeHelper::stringOrNull($token) ?? '')]);
    }

    /**
     * For IdentityInterface
     *
     * @throws LogicException if the user has no ID, before it is saved
     */
    #[Override]
    public function getId(): int
    {
        return TypeHelper::intOrNull($this->getAttribute('id'))
            ?? throw new LogicException('The user has no ID before it is saved');
    }

    /**
     * For IdentityInterface
     */
    #[Override]
    public function getAuthKey(): ?string
    {
        // yii\web\User::switchIdentity() calls this for the session and again for the identity cookie.
        // Issue (and save) only one key per instance; a failure is not cached so that a later call can retry.
        self::$issuedAuthKeys ??= new WeakMap();
        if (!isset(self::$issuedAuthKeys[$this])) {
            $authKey = $this->issueAuthKey();
            if ($authKey === null) {
                return null;
            }

            self::$issuedAuthKeys[$this] = $authKey;
        }

        return self::$issuedAuthKeys[$this];
    }

    private function issueAuthKey(): ?string
    {
        $newKeyModel = Yii::createObject([
            'class' => UserAuthKey::class,
            'user_id' => $this->id,
        ]);

        try {
            if (!$newKeyModel->save()) {
                Yii::error(
                    vsprintf("Failed to save an auth key for user '%s': %s", [
                        (string)$this->id,
                        Json::encode($newKeyModel->getFirstErrors()),
                    ]),
                    __METHOD__,
                );
                return null;
            }
        } catch (DbException $e) {
            // An error inside a transaction aborts it (PostgreSQL), so let the caller handle it
            if ($newKeyModel::getDb()->getTransaction() !== null) {
                throw $e;
            }

            // Do not log the message; it contains the executed SQL with the auth key hash
            Yii::error(
                vsprintf("Failed to save an auth key for user '%s': database error (SQLSTATE %s)", [
                    (string)$this->id,
                    TypeHelper::stringOrNull($e->errorInfo[0] ?? null) ?? 'unknown',
                ]),
                __METHOD__,
            );
            return null;
        }

        return $newKeyModel->auth_key_raw;
    }

    /**
     * For IdentityInterface
     */
    #[Override]
    public function validateAuthKey(#[SensitiveParameter] $authKey): bool
    {
        $authKey = trim((string)$authKey);

        // Do not use the raw auth key as the profiling token, so that it is not logged
        $profileToken = "user #{$this->id}";
        Yii::beginProfile($profileToken, __METHOD__);
        $query = UserAuthKey::find()
            ->andWhere([
                'user_id' => $this->id,
                'auth_key_hint' => UserAuthKey::raw2hint($authKey),
            ])
            ->orderBy([
                'id' => SORT_DESC,
            ]);

        $result = false;
        foreach ($query->each() as $authModel) {
            if ($authModel->validateHash($authKey)) {
                $result = true;
                break;
            }
        }
        Yii::endProfile($profileToken, __METHOD__);

        return $result;
    }

    public function hasPassword(): bool
    {
        return $this->password !== null;
    }

    /**
     * Whether the user can sign in without a password, i.e., has at least one passkey
     */
    public function canDisablePassword(): bool
    {
        return $this->hasPassword() && $this->getUserPasskeys()->exists();
    }

    /**
     * Whether deleting one of the passkeys still leaves a way to sign in
     *
     * The last passkey cannot be deleted while the password is disabled.
     */
    public function canDeletePasskey(): bool
    {
        return $this->hasPassword() || (int)$this->getUserPasskeys()->count() > 1;
    }

    #[NoDiscard('the result is the outcome of the check')]
    public function validatePassword(#[SensitiveParameter] mixed $password): bool
    {
        if ($this->password === null) {
            // Spend the same time as a real verification, so as not to reveal
            // that this user has no password
            (void)Password::verify(TypeHelper::stringOrNull($password) ?? '', Password::dummyHash());
            return false;
        }

        return Password::verify(TypeHelper::stringOrNull($password) ?? '', $this->password);
    }

    public function rehashPasswordIfNeeded(#[SensitiveParameter] string $password): bool
    {
        if ($this->password === null || !Password::needsRehash($this->password)) {
            return false;
        }
        $this->password = Password::hash($password);
        return true;
    }

    public function changePassword(#[SensitiveParameter] string $newPassword): bool
    {
        $this->password = Password::hash($newPassword);
        if (!$this->save()) {
            return false;
        }

        UserPasswordRecoveryKey::updateAll(
            [
                'revoked_at' => DateTimeHelper::isoNow(),
                'revoked_reason' => UserPasswordRecoveryKeyRevokeReason::REASON_PASSWORD_CHANGED,
            ],
            [
                'and',
                ['user_id' => $this->id],
                ['used_at' => null],
                ['revoked_at' => null],
            ],
        );

        return true;
    }

    /**
     * Forgets the password so that the user can sign in with passkeys only
     *
     * The database also enforces that the user still has at least one passkey
     * when the transaction is committed.
     */
    public function disablePassword(): bool
    {
        if (!$this->canDisablePassword()) {
            return false;
        }

        $this->password = null;
        return $this->save(false, ['password']);
    }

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
            'profile' => [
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
            ],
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
            'profile' => [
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
            ],
            'stats' => $stats !== null ? $stats->toJsonArray() : null,
        ];
    }

    public function getUserJsonPath(): string
    {
        return Yii::getAlias('@app/runtime/user-json') . '/' . $this->id . '.json.gz';
    }

    /**
     * Returns the blackout setting of the result images; an unknown value blacks out everyone else
     */
    public function getBlackoutMode(): BlackoutMode
    {
        // An unsaved user has no value until the default of the column applies
        return BlackoutMode::tryFrom($this->blackout ?? '') ?? BlackoutMode::Always;
    }

    /**
     * Returns the blackout setting of the details of Splatoon 2 battles; no value or an unknown one blacks
     * out everyone else
     */
    public function getBlackoutListMode(): BlackoutMode
    {
        return BlackoutMode::tryFrom($this->blackout_list ?? '') ?? BlackoutMode::Always;
    }

    public function getIsUserJsonReady(): bool
    {
        return file_exists($this->getUserJsonPath()) && filesize($this->getUserJsonPath()) > 0;
    }

    public function getUserJsonLastUpdatedAt(): int|false
    {
        return filemtime($this->getUserJsonPath());
    }

    public function getIdenticonHash(): string
    {
        return substr(
            hash_hmac(
                'sha256',
                sprintf('uid=%08d', $this->id),
                Url::to(['site/index'], true),
            ),
            0,
            32,
        );
    }

    public function getJdenticonPngUrl(): string
    {
        return $this->getJdenticonUrl('png');
    }

    public function getJdenticonUrl(string $ext = 'svg'): string
    {
        return Url::to(
            Yii::getAlias('@jdenticon') . '/' . rawurlencode($this->identiconHash) . '.svg',
            true,
        );
    }

    public function getIconUrl(string $ext = 'svg'): string
    {
        return $this->userIcon !== null
            ? $this->userIcon->url
            : $this->getJdenticonUrl($ext);
    }

    public function getGuessedSplatfest2Region(): Region2
    {
        $regionID = new Query()
            ->select([
                'id' => '{{region2}}.[[id]]',
            ])
            ->from('battle2')
            ->innerJoin('mode2', '{{battle2}}.[[mode_id]] = {{mode2}}.[[id]]')
            ->innerJoin('lobby2', '{{battle2}}.[[lobby_id]] = {{lobby2}}.[[id]]')
            ->innerJoin('rule2', '{{battle2}}.[[rule_id]] = {{rule2}}.[[id]]')
            ->innerJoin('splatfest2', '{{battle2}}.[[end_at]] <@ {{splatfest2}}.[[query_term]]')
            ->innerJoin('splatfest2_region', '{{splatfest2}}.[[id]] = {{splatfest2_region}}.[[fest_id]]')
            ->innerJoin('region2', '{{splatfest2_region}}.[[region_id]] = {{region2}}.[[id]]')
            ->andWhere([
                '{{battle2}}.[[user_id]]' => (int)$this->id,
                '{{mode2}}.[[key]]' => 'fest',
                '{{rule2}}.[[key]]' => 'nawabari', // It should be Turf War
                '{{lobby2}}.[[key]]' => ['standard', 'fest_normal', 'squad_4'],
            ])
            ->groupBy([
                '{{region2}}.[[id]]',
            ])
            ->orderBy([
                'COUNT(*)' => SORT_DESC,
                '{{region2}}.[[id]]' => SORT_ASC,
            ])
            ->limit(1)
            ->scalar();
        return TypeHelper::instanceOf(
            (!TypeHelper::isBlank($regionID) ? Region2::findOne(['id' => (int)$regionID]) : null)
                ?? Region2::findOne(['key' => 'jp']), // default
            Region2::class,
        );
    }

    public static function onLogin(self $user, int $loginMethod): void
    {
        UserNotifier::loggedIn($user, $loginMethod);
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
