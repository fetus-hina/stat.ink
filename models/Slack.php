<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\AppParams;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\httpclient\Client as HttpClient;
use yii\httpclient\CurlTransport;
use yii\httpclient\Exception as HttpClientException;

use function implode;
use function rawurlencode;
use function sprintf;
use function str_contains;
use function trim;
use function vsprintf;

/**
 * This is the model class for table "slack".
 *
 * @property int $id
 * @property int $user_id
 * @property int $language_id
 * @property string $webhook_url
 * @property string|null $username
 * @property string|null $icon
 * @property string|null $channel
 * @property bool $suspended
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property Language $language
 * @property User $user
 */
final class Slack extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'slack';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'language_id', 'webhook_url', 'created_at', 'updated_at'], 'required'],
            [['user_id', 'language_id'], 'integer'],
            [['suspended'], 'boolean'],
            [['created_at', 'updated_at'], 'safe'],
            [['webhook_url', 'icon'], 'string', 'max' => 256],
            [['username'], 'string', 'max' => 15],
            [['channel'], 'string', 'max' => 22],
            [['language_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Language::class,
                'targetAttribute' => ['language_id' => 'id'],
            ],
            [['user_id'], 'exist', 'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id'],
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
            'id' => 'ID',
            'user_id' => 'User ID',
            'language_id' => 'Language ID',
            'webhook_url' => 'Webhook Url',
            'username' => 'Username',
            'icon' => 'Icon',
            'channel' => 'Channel',
            'suspended' => 'Suspended',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * @return ActiveQuery<Language>
     */
    public function getLanguage(): ActiveQuery
    {
        return $this->hasOne(Language::class, ['id' => 'language_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Returns whether the icon is a URL (sent as icon_url) rather than an emoji :shortcode: (icon_emoji)
     *
     * An icon with // is a URL, which SlackAddForm validates as one.
     */
    public static function isIconUrl(string $icon): bool
    {
        return str_contains($icon, '//');
    }

    public function send(Battle|Battle2|Battle3 $battle, bool $realSend = true): ?string
    {
        return match (true) {
            $battle instanceof Battle => $this->sendSplatoon1($battle, $realSend),
            $battle instanceof Battle2 => $this->sendSplatoon2($battle, $realSend),
            $battle instanceof Battle3 => $this->sendSplatoon3($battle, $realSend),
        };
    }

    private function sendSplatoon1(Battle $battle, bool $realSend = true): ?string
    {
        $lang = $this->language->lang ?? 'en-US';
        $i18n = Yii::$app->i18n;
        $formatter = Yii::$app->formatter;
        $formatter->locale = $lang;
        $formatter->timeZone = 'Etc/UTC';

        $winlose = $i18n->translate(
            'app-slack',
            $battle->is_win === null
                ? '???'
                : ($battle->is_win ? 'won' : 'lost'),
            [],
            $lang,
        );
        $rule = $i18n->translate(
            'app-rule',
            $battle->rule->name ?? $i18n->translate('app-slack', 'unknown mode', [], $lang),
            [],
            $lang,
        );
        $stage = $i18n->translate(
            'app-map',
            $battle->map->name ?? $i18n->translate('app-slack', 'unknown stage', [], $lang),
            [],
            $lang,
        );
        $url = Url::to(['show/battle', 'screen_name' => $battle->user->screen_name, 'battle' => $battle->id], true);

        $attachment = [
            'fallback' => $i18n->translate(
                'app-slack',
                '{name}: Just {winlose} {rule} at {stage}. {url}',
                [
                    'name' => $battle->user->name,
                    'winlose' => $winlose,
                    'rule' => $rule,
                    'stage' => $stage,
                    'url' => $url,
                ],
                $lang,
            ),
            'text' => $i18n->translate(
                'app-slack',
                '{name}: Just {winlose} {rule} at {stage}. <{url}|Detail>',
                [
                    'name' => $battle->user->name,
                    'winlose' => $winlose,
                    'rule' => $rule,
                    'stage' => $stage,
                    'url' => $url,
                    'id' => $battle->id,
                ],
                $lang,
            ),
            'fields' => [
                [
                    'title' => $i18n->translate('app', 'Mode', [], $lang),
                    'value' => $rule,
                    'short' => true,
                ],
                [
                    'title' => $i18n->translate('app', 'Stage', [], $lang),
                    'value' => $stage,
                    'short' => true,
                ],
                [
                    'title' => $i18n->translate('app', 'Weapon', [], $lang),
                    'value' => $i18n->translate('app-weapon', $battle->weapon->name ?? '???', [], $lang),
                    'short' => true,
                ],
                [
                    'title' => $i18n->translate('app-results', 'Kill / Death', [], $lang),
                    'value' => sprintf('%s / %s', $battle->kill ?? '?', $battle->death ?? '?'),
                    'short' => true,
                ],
            ],
            'color' => $battle->is_win === null
                ? '#cccccc'
                : ($battle->is_win ? '#3969b3' : '#ec6110'),
        ];
        if ($battle->battleImageResult !== null) {
            $attachment['image_url'] = $battle->battleImageResult->url;
        }
        return $this->doSend([
            'attachments' => [
                $attachment,
            ],
        ], $realSend);
    }

    private function sendSplatoon2(Battle2 $battle, bool $realSend = true): ?string
    {
        $lang = $this->language->lang ?? 'en-US';
        $i18n = Yii::$app->i18n;
        $formatter = Yii::$app->formatter;
        $formatter->locale = $lang;
        $formatter->timeZone = 'Etc/UTC';

        $winlose = $i18n->translate(
            'app-slack',
            $battle->is_win === null
                ? '???'
                : ($battle->is_win ? 'won' : 'lost'),
            [],
            $lang,
        );
        $rule = $i18n->translate(
            'app-rule2',
            $battle->rule->name ?? $i18n->translate('app-slack', 'unknown mode', [], $lang),
            [],
            $lang,
        );
        $stage = $i18n->translate(
            'app-map2',
            $battle->map->name ?? $i18n->translate('app-slack', 'unknown stage', [], $lang),
            [],
            $lang,
        );
        $url = Url::to(
            ['show-v2/battle',
                'screen_name' => $battle->user->screen_name,
                'battle' => $battle->id,
            ],
            true,
        );

        $attachment = [
            'fallback' => $i18n->translate(
                'app-slack',
                '{name}: Just {winlose} {rule} at {stage}. {url}',
                [
                    'name' => $battle->user->name,
                    'winlose' => $winlose,
                    'rule' => $rule,
                    'stage' => $stage,
                    'url' => $url,
                ],
                $lang,
            ),
            'text' => $i18n->translate(
                'app-slack',
                '{name}: Just {winlose} {rule} at {stage}. <{url}|Detail>',
                [
                    'name' => $battle->user->name,
                    'winlose' => $winlose,
                    'rule' => $rule,
                    'stage' => $stage,
                    'url' => $url,
                    'id' => $battle->id,
                ],
                $lang,
            ),
            'fields' => [
                [
                    'title' => $i18n->translate('app', 'Mode', [], $lang),
                    'value' => $rule,
                    'short' => true,
                ],
                [
                    'title' => $i18n->translate('app', 'Stage', [], $lang),
                    'value' => $stage,
                    'short' => true,
                ],
                [
                    'title' => $i18n->translate('app', 'Weapon', [], $lang),
                    'value' => $i18n->translate('app-weapon2', $battle->weapon->name ?? '???', [], $lang),
                    'short' => true,
                ],
                [
                    'title' => $i18n->translate('app-results', 'Kill / Death', [], $lang),
                    'value' => sprintf('%s / %s', $battle->kill ?? '?', $battle->death ?? '?'),
                    'short' => true,
                ],
            ],
            'color' => $battle->is_win === null
                ? '#cccccc'
                : ($battle->is_win ? '#3969b3' : '#ec6110'),
        ];
        if ($battle->battleImageResult !== null) {
            $attachment['image_url'] = $battle->battleImageResult->url;
        }
        return $this->doSend([
            'attachments' => [
                $attachment,
            ],
        ], $realSend);
    }

    private function sendSplatoon3(Battle3 $battle, bool $realSend = true): ?string
    {
        $lang = $this->language->lang ?? 'en-US';
        $i18n = Yii::$app->i18n;
        $formatter = Yii::$app->formatter;
        $formatter->locale = $lang;
        $formatter->timeZone = 'Etc/UTC';

        $winlose = $i18n->translate('app-results', $battle->result->name ?? '???', [], $lang);
        $rule = $battle->rule !== null
            ? $i18n->translate('app-rule3', $battle->rule->name, [], $lang)
            : $i18n->translate('app-slack', 'unknown mode', [], $lang);
        $stage = $battle->map !== null
            ? $i18n->translate('app-map3', $battle->map->name, [], $lang)
            : $i18n->translate('app-slack', 'unknown stage', [], $lang);
        $url = Url::to(
            ['show-v3/battle',
                'screen_name' => $battle->user->screen_name,
                'battle' => $battle->uuid,
            ],
            true,
        );

        $attachment = [
            'fallback' => $i18n->translate(
                'app-slack',
                '{name}: Just {winlose} {rule} at {stage}. {url}',
                [
                    'name' => $battle->user->name,
                    'winlose' => $winlose,
                    'rule' => $rule,
                    'stage' => $stage,
                    'url' => $url,
                ],
                $lang,
            ),
            'text' => implode(' ', [
                ':squid:',
                $i18n->translate(
                    'app-slack',
                    '{name}: Just {winlose} {rule} at {stage}. <{url}|Detail>',
                    [
                        'name' => $battle->user->name,
                        'winlose' => $winlose,
                        'rule' => $rule,
                        'stage' => $stage,
                        'url' => $url,
                        'id' => $battle->id,
                    ],
                    $lang,
                ),
            ]),
            'fields' => [
                [
                    'title' => $i18n->translate('app', 'Lobby', [], $lang),
                    'value' => $i18n->translate('app-lobby3', $battle->lobby->name ?? '???', [], $lang),
                    'short' => true,
                ],
                [
                    'title' => $i18n->translate('app', 'Mode', [], $lang),
                    'value' => $rule,
                    'short' => true,
                ],
                [
                    'title' => $i18n->translate('app', 'Stage', [], $lang),
                    'value' => $stage,
                    'short' => true,
                ],
                [
                    'title' => $i18n->translate('app', 'Weapon', [], $lang),
                    'value' => $i18n->translate('app-weapon3', $battle->weapon->name ?? '???', [], $lang),
                    'short' => true,
                ],
                [
                    'title' => $i18n->translate('app-results', 'Kills / Deaths', [], $lang),
                    'value' => vsprintf('%s / %s', [
                        (string)($battle->kill ?? '?'),
                        (string)($battle->death ?? '?'),
                    ]),
                    'short' => true,
                ],
                [
                    'title' => $i18n->translate('app', 'Special', [], $lang),
                    'value' => (string)($battle->special ?? '?'),
                    'short' => true,
                ],
            ],
            'color' => match ($battle->result?->label_color) {
                'success' => '#3969b3', // win
                'danger' => '#ec6110', // lose
                default => '#cccccc', // draw or unknown
            },
        ];
        if ($battle->battleImageResult3 !== null) {
            $attachment['image_url'] = vsprintf('%s/%s', [
                Yii::getAlias('@imageurl'),
                $battle->battleImageResult3->filename,
            ]);
        } elseif (
            AppParams::useS3ImgGen() &&
            $battle->rule !== null
        ) {
            $attachment['image_url'] = vsprintf('https://s3-img-gen.stats.ink/results/%s/%s.jpg', [
                rawurlencode(
                    $this->language->getLanguageId(), // get "ja-JP", removed "@calendar=..."
                ),
                rawurlencode($battle->uuid),
            ]);
        }

        return $this->doSend(
            [
                'attachments' => [$attachment],
            ],
            $realSend,
        );
    }

    public function sendTest(): bool
    {
        $lang = $this->language->lang ?? 'en-US';
        $i18n = Yii::$app->i18n;
        $formatter = Yii::$app->formatter;
        $formatter->locale = $lang;
        $formatter->timeZone = 'Etc/UTC';

        $result = $this->doSend(
            [
                'text' => sprintf(
                    "%s (%s)\nThis is a Webhook test message by %s with %s",
                    $i18n->translate('app', 'Keep doing it.', [], $lang),
                    $formatter->asDatetime(DateTimeHelper::requestTime(), 'long'),
                    Yii::$app->user->getIdentity()->name ?? '(Guest)',
                    Yii::$app->name,
                ),
            ],
            true,
        );

        return $result !== null;
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    protected function buildRealQuery(array $params): array
    {
        if (!isset($params['username']) && !TypeHelper::isBlank($this->username)) {
            $params['username'] = $this->username;
        }

        if (str_contains($this->webhook_url, '//hooks.slack.com/')) {
            if (
                !isset($params['icon_emoji']) &&
                !isset($params['icon_url']) &&
                trim((string)$this->icon) !== ''
            ) {
                if (self::isIconUrl(trim((string)$this->icon))) {
                    $params['icon_url'] = trim((string)$this->icon);
                } else {
                    $params['icon_emoji'] = trim((string)$this->icon);
                }
            }

            if (
                !isset($params['channel']) &&
                trim((string)$this->channel) !== ''
            ) {
                $params['channel'] = trim((string)$this->channel);
            }
        }

        return $params;
    }

    /**
     * @param array<string, mixed> $params
     */
    protected function doSend(array $params, bool $realSend): ?string
    {
        $params = Json::encode($this->buildRealQuery($params));
        if (!$realSend) {
            return $params;
        }

        try {
            $client = Yii::createObject([
                'class' => HttpClient::class,
                'transport' => Yii::createObject(['class' => CurlTransport::class]),
            ]);
            $response = $client->createRequest()
                ->setOptions([
                    'timeout' => 30,
                    'userAgent' => sprintf(
                        '%s/%s (+https://github.com/fetus-hina/stat.ink)',
                        Yii::$app->name,
                        Yii::$app->version,
                    ),
                ])
                ->setMethod('post')
                ->setUrl($this->webhook_url)
                ->setHeaders(['Content-Type' => 'application/json'])
                ->setContent($params)
                ->send();
            if (!$response->isOk) {
                return null;
            }
        } catch (HttpClientException) {
            return null;
        }

        return $params;
    }
}
