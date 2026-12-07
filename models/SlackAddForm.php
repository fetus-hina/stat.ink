<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\db\Now;
use yii\base\Model;
use yii\helpers\ArrayHelper;

use function implode;
use function is_string;
use function preg_match;
use function preg_quote;
use function sprintf;
use function str_contains;
use function strtolower;
use function trim;
use function vsprintf;

final class SlackAddForm extends Model
{
    /** @var string|null */
    public mixed $webhook_url = null;

    /** @var string|null */
    public mixed $username = null;

    /** @var string|null */
    public mixed $icon = null;

    /** @var string|null */
    public mixed $channel = null;

    /** @var int|null */
    public mixed $language_id = null;

    #[Override]
    public function rules(): array
    {
        $discordError = Yii::t('app-user', 'Make empty this field when you are using Discord.');

        return [
            [['webhook_url', 'language_id'], 'required'],
            [['username', 'icon', 'channel'], 'filter',
                // The values other than strings (null included) are left to the validators
                'filter' => static fn (mixed $v): mixed => is_string($v)
                    ? (trim($v) === '' ? null : trim($v))
                    : $v,
            ],
            [['webhook_url'], 'url'],
            [['webhook_url'], 'validateWebhookUrl'],

            // Disable these fields when a Discord Webhook URL is specified
            //  cf. https://github.com/fetus-hina/stat.ink/issues/1212
            [['username', 'icon', 'channel'], 'string',
                'length' => 0,
                'message' => $discordError,
                'notEqual' => $discordError,
                'tooLong' => $discordError,
                'tooShort' => $discordError,
                'when' => static fn (self $model): bool => is_string($model->webhook_url) &&
                    str_contains(strtolower($model->webhook_url), '//discord'),
                'whenClient' => '()=>$("#slackaddform-webhook_url").val().toLowerCase().includes("//discord")',
            ],

            [['username'], 'match',
                'pattern' => '/^[a-zA-Z0-9._-]{1,21}$/',
            ],
            [['icon'], 'match', 'pattern' => '/^:[a-zA-Z0-9+._-]+:$/',
                'when' => static fn (self $model): bool => is_string($model->icon) && !str_contains($model->icon, '//'),
                'whenClient' => '()=>!$("#slackaddform-icon").val().includes("//")',
            ],
            [['icon'], 'url',
                'when' => static fn (self $model): bool => is_string($model->icon) && str_contains($model->icon, '//'),
                'whenClient' => '()=>$("#slackaddform-icon").val().includes("//")',
            ],
            [['channel'], 'match',
                'pattern' => vsprintf('/^%s$/', [
                    implode('|', [
                        '(?:#[a-z0-9_-]{1,21})',
                        '(?:@[a-zA-Z0-9._-]{1,21})',
                    ]),
                ]),
            ],
            // Checked before the exist validator, which passes the value to the database as it is
            [['language_id'], 'integer', 'min' => 1],
            // The ID is an INTEGER column. The upper bound is another rule, which is skipped after an error
            // of the rule above, as NumberValidator also compares a value that is not a number with it.
            [['language_id'], 'integer', 'max' => 0x7fffffff],
            [['language_id'], 'exist',
                'targetClass' => Language::class,
                'targetAttribute' => 'id',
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
            'webhook_url' => Yii::t('app-user', 'Webhook URL'),
            'username' => Yii::t('app-user', 'User Name'),
            'icon' => Yii::t('app', 'Icon'),
            'channel' => Yii::t('app', 'Channel'),
            'language_id' => Yii::t('app', 'Language'),
        ];
    }

    public function validateWebhookUrl(string $attr, mixed $params): void
    {
        // The url validator above has reported a value other than a string
        $url = ArrayHelper::getValue($this, $attr);
        if ($this->hasErrors($attr) || !is_string($url)) {
            return;
        }

        $quote = static fn (string $regex): string => preg_quote($regex, '/');
        $okUrls = [
            // Slack
            sprintf(
                '/^%s/ui',
                $quote('https://hooks.slack.com/services/'),
            ),

            // Discord
            sprintf('/^%s/ui', implode('', [
                $quote('https://'),
                sprintf('(?:%s)', implode('|', [
                    $quote('discord.com'),
                    $quote('discordapp.com'),
                ])),
                $quote('/api/webhooks/'),
                '\d+', // snowflake
                $quote('/'),
                '[0-9A-Za-z_-]+',
                $quote('/slack'),
            ])),
        ];

        foreach ($okUrls as $regex) {
            if (preg_match($regex, $url) === 1) {
                return;
            }
        }

        $this->addError(
            $attr,
            Yii::t('yii', '{attribute} is not a valid URL.', [
                'attribute' => $this->getAttributeLabel($attr),
            ]),
        );
    }

    public function save(User $user): bool
    {
        $model = Yii::createObject(Slack::class);
        $model->attributes = $this->attributes;
        $model->user_id = $user->id;
        $model->suspended = false;
        $model->created_at = new Now();
        $model->updated_at = new Now();
        return $model->save();
    }
}
