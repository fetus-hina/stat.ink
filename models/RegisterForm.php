<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\Password;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\Now;
use app\enums\BlackoutMode;
use yii\base\Model;

final class RegisterForm extends Model
{
    /**
     * Registration without password; the user signs in with the passkey created at the same time
     */
    public const string SCENARIO_PASSKEY = 'passkey';

    /**
     * @var string|null
     */
    public mixed $screen_name = null;
    /**
     * @var string|null
     */
    public mixed $password = null;
    /**
     * @var string|null
     */
    public mixed $password_repeat = null;
    /**
     * @var string|null
     */
    public mixed $name = null;

    #[Override]
    public function scenarios(): array
    {
        return [
            self::SCENARIO_DEFAULT => ['screen_name', 'password', 'password_repeat', 'name'],
            self::SCENARIO_PASSKEY => ['screen_name', 'name'],
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['screen_name', 'password', 'password_repeat'], 'required'],
            [['screen_name'], 'string', 'max' => 15],
            [['screen_name'], 'match',
                'pattern' => '/^[a-zA-Z0-9_]{1,15}$/',
                'message' => Yii::t(
                    'app-user',
                    '{attribute} must be at most 15 alphanumeric or underscore characters.',
                ),
            ],
            [['screen_name'], 'unique',
                'targetClass' => User::class,
                'targetAttribute' => ['screen_name'],
                'message' => Yii::t('app-user', 'This {attribute} is already in use.'),
            ],
            [['name'], 'string', 'max' => 15],
            [['password'], 'string', 'min' => 10],
            [['password_repeat'], 'compare',
                'compareAttribute' => 'password',
                'operator' => '===',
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
            'screen_name' => Yii::t('app-user', 'Screen Name (Login Name)'),
            'password' => Yii::t('app', 'Password'),
            'password_repeat' => Yii::t('app-user', 'Password (again)'),
            'name' => Yii::t('app-user', 'Name (for display)'),
        ];
    }

    public function toUserModel(): User
    {
        $screenName = TypeHelper::string($this->screen_name);

        $u = new User();
        $u->name = TypeHelper::isBlank($this->name) ? $screenName : TypeHelper::string($this->name);
        $u->screen_name = $screenName;
        $u->password = $this->scenario === self::SCENARIO_PASSKEY
            ? null
            : Password::hash(TypeHelper::string($this->password));
        $u->api_key = User::generateNewApiKey();
        $u->blackout = BlackoutMode::No->value;
        $u->default_language_id = $this->getCurrentLanguageId();
        $u->region_id = $this->getCurrentRegionId();
        $u->link_mode_id = $this->getDefaultLinkModeId();
        $u->join_at = new Now();
        $u->hide_data_on_toppage = false;
        return $u;
    }

    private function getCurrentLanguageId(): int
    {
        return TypeHelper::instanceOf(Language::findOne(['lang' => Yii::$app->language]), Language::class)->id;
    }

    private function getCurrentRegionId(): int
    {
        return TypeHelper::instanceOf(Region::findOne(['key' => 'jp']), Region::class)->id;
    }

    private function getDefaultLinkModeId(): int
    {
        return TypeHelper::instanceOf(LinkMode::findOne(['key' => 'in_game']), LinkMode::class)->id;
    }
}
