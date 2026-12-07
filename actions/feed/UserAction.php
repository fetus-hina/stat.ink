<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\feed;

use DateTimeImmutable;
use DateTimeZone;
use Laminas\Feed\Writer\Feed as FeedWriter;
use Laminas\Feed\Writer\Version;
use Override;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\FeedEntryContent;
use app\components\helpers\TypeHelper;
use app\models\Battle;
use app\models\User;
use app\models\UserFeedForm;
use jp3cki\uuid\NS as UuidNS;
use jp3cki\uuid\Uuid;
use yii\base\Action;
use yii\helpers\Html;
use yii\helpers\Url;

use function implode;
use function sprintf;
use function strtotime;
use function vsprintf;

final class UserAction extends Action
{
    #[Override]
    public function init(): void
    {
        parent::init();
        Yii::$app->timeZone = 'Etc/UTC';
        Yii::$app->language = 'en-US';
    }

    /**
     * @return array{error: mixed}|string
     */
    public function run(): array|string
    {
        $request = Yii::$app->getRequest();
        $resp = Yii::$app->getResponse();
        $model = UserFeedForm::validateData(
            [
                'lang' => $request->get('lang'),
                'screen_name' => $request->get('screen_name'),
                'type' => $request->get('type'),
            ],
        );
        if ($model->hasErrors()) {
            $resp->format = 'json';
            $resp->statusCode = 404;
            $resp->statusText = 'Not Found';
            return ['error' => $model->getErrors()];
        }

        $lang = TypeHelper::string($model->lang);
        $feedType = TypeHelper::string($model->type);

        $resp->format = 'raw';

        if (($user = User::findOne(['screen_name' => $model->screen_name])) === null) {
            $resp->format = 'json';
            $resp->statusCode = 500;
            $resp->statusText = 'Internal Server Error';
            return ['error' => 'something happend'];
        }

        $now = new DateTimeImmutable()
            ->setTimezone(new DateTimeZone('Etc/UTC'))
            ->setTimestamp(DateTimeHelper::requestTime());

        $feed = new FeedWriter();
        $feed->setGenerator(
            vsprintf('%s/%s %s/%s', [
                Yii::$app->name,
                Yii::$app->version,
                'Laminas-Feed-Writer',
                Version::VERSION,
            ]),
            Yii::$app->version,
            Url::home(true),
        );
        $feed->setTitle(
            Yii::t(
                'app',
                '{name}\'s Splat Log',
                ['name' => $user->name],
                $lang,
            ),
        );
        $feed->setDescription(
            Yii::t(
                'app',
                '{name}\'s Splat Log',
                ['name' => $user->name],
                $lang,
            ),
        );
        $feed->setId(
            Uuid::v5(
                UuidNS::url(),
                Url::to(['show-compat/user', 'screen_name' => $user->screen_name], true),
            )->formatAsUri(),
        );
        $feed->setLink(
            Url::to(['show/user', 'screen_name' => $user->screen_name], true),
        );
        // 複数の言語を持たすことはできなさげ
        foreach (['atom', 'rss'] as $type) {
            $feed->setFeedLink(
                Url::to(
                    ['feed/user',
                        'lang' => $lang,
                        'screen_name' => $user->screen_name,
                        'type' => $type,
                    ],
                    true,
                ),
                $type,
            );
        }
        $feed->addAuthors([
            [
                'name' => Yii::$app->name,
                'uri' => Url::home(true),
            ],
            [
                'name' => $user->name,
                'uri' => Url::to(['show/user', 'screen_name' => $user->screen_name], true),
            ],
        ]);
        $feed->setCopyright(
            sprintf('Copyright (C) 2015-%s AIZAWA Hina', $now->format('Y')),
        );
        $feed->setLanguage($lang);
        $feed->setEncoding('UTF-8');
        $feed->setDateModified($now->getTimestamp());
        $feed->setLastBuildDate($now->getTimestamp());
        $feed->setBaseUrl(Url::home(true));

        //FIXME
        $feed->addCategories(
            $lang === 'ja-JP'
                ? [
                    ['term' => 'ゲーム'],
                    ['term' => 'スプラトゥーン'],
                    ['term' => 'イカログ'],
                ]
                : [
                    ['term' => 'Game'],
                    ['term' => 'Splatoon'],
                    ['term' => 'Splatlog'],
                ],
        );

        $battles = Battle::find()
            ->with([
                'battleImageJudge',
                'battleImageResult',
                'lobby',
                'map',
                'rule',
                'weapon',
                'rank',
                'rankAfter',
            ])
            ->andWhere(['user_id' => $user->id])
            ->limit(50)
            ->all();
        foreach ($battles as $battle) {
            $entry = $feed->createEntry();
            $entry->addAuthor([
                'name' => $user->name,
                'uri' => Url::to(['show/user', 'screen_name' => $user->screen_name], true),
            ]);
            $at = TypeHelper::int(strtotime($battle->at));
            $entry->setDateCreated($at);
            $entry->setDateModified($at);
            $entry->setId(
                Uuid::v5(
                    UuidNS::url(),
                    Url::to(['show/battle', 'screen_name' => $user->screen_name, 'battle' => $battle->id], true),
                )->formatAsUri(),
            );
            $entry->setLink(
                Url::to(
                    [
                        'show/battle',
                        'screen_name' => $user->screen_name,
                        'battle' => $battle->id,
                    ],
                    true,
                ),
            );
            $entry->setTitle(
                FeedEntryContent::title(
                    sprintf(
                        '%s / %s / %s - %s (#%d)',
                        $battle->rule !== null ? Yii::t('app-rule', $battle->rule->name, [], $lang) : '???',
                        $battle->map !== null ? Yii::t('app-map', $battle->map->name, [], $lang) : '???',
                        $battle->is_win !== null
                            ? Yii::t('app-results', $battle->is_win ? 'Won' : 'Lost', [], $lang)
                            : '???',
                        $user->name,
                        $battle->id,
                    ),
                    $feedType,
                ),
            );
            $entry->setContent($this->makeEntryContent($battle, $lang));
            $feed->addEntry($entry);
        }

        $contentType = [
            'atom' => 'application/atom+xml; charset=UTF-8',
            'rss' => 'application/rss+xml; charset=UTF-8',
        ];
        $resp->format = 'raw';
        $resp->headers->set('Content-Type', $contentType[$feedType] ?? 'text/xml; charset=UTF-8');
        return $feed->export($feedType);
    }

    protected function makeEntryContent(Battle $battle, string $lang): string
    {
        $html = '';
        // The img tags are written by hand: Html::img() omits the slash of the void element, and
        // the Atom renderer of laminas-feed loads the content as XML (unless ext-tidy is loaded)
        if ($battle->battleImageResult !== null || $battle->battleImageJudge !== null) {
            $html .= '<p>';
            if ($battle->battleImageResult !== null) {
                $html .= sprintf('<img src="%s" />', Html::encode($battle->battleImageResult->url));
            }
            if ($battle->battleImageJudge !== null) {
                $html .= sprintf('<img src="%s" />', Html::encode($battle->battleImageJudge->url));
            }
            $html .= '</p>';
        }
        $dl = [];
        $addItem = static function (string $label, string $value) use (&$dl): void {
            $dl[] = Html::tag('dt', Html::encode($label));
            $dl[] = Html::tag('dd', Html::encode($value));
        };
        $addTranslatedItem = static function (string $label, string $value, string $category) use ($addItem, $lang): void {
            $addItem(
                Yii::t('app', $label, [], $lang),
                Yii::t($category, $value, [], $lang),
            );
        };
        if ($battle->lobby !== null) {
            $addTranslatedItem('Lobby', $battle->lobby->name, 'app-rule');
        }
        if ($battle->rule !== null) {
            $addTranslatedItem('Mode', $battle->rule->name, 'app-rule');
        }
        if ($battle->map !== null) {
            $addTranslatedItem('Stage', $battle->map->name, 'app-map');
        }
        if ($battle->weapon !== null) {
            $addTranslatedItem('Weapon', $battle->weapon->name, 'app-weapon');
        }
        if ($battle->rank !== null || $battle->rankAfter !== null) {
            $addItem(
                Yii::t('app', 'Rank', [], $lang),
                sprintf(
                    '%s → %s',
                    $battle->rank !== null
                        ? sprintf(
                            '%s %s',
                            Yii::t('app-rank', $battle->rank->name, [], $lang),
                            $battle->rank_exp ?? '',
                        )
                        : '???',
                    $battle->rankAfter !== null
                        ? sprintf(
                            '%s %s',
                            Yii::t('app-rank', $battle->rankAfter->name, [], $lang),
                            $battle->rank_exp_after ?? '',
                        )
                        : '???',
                ),
            );
        }
        if ($battle->level !== null) {
            $addItem(Yii::t('app', 'Level', [], $lang), (string)$battle->level);
        }
        if ($battle->is_win !== null) {
            $addItem(
                Yii::t('app-results', 'Result', [], $lang),
                Yii::t('app-results', $battle->is_win ? 'WON' : 'LOST', [], $lang),
            );
            if ($battle->isGachi && $battle->is_knock_out !== null) {
                $dl[] = Html::tag('dt', Html::encode(
                    Yii::t('app-results', $battle->is_knock_out ? 'KNOCKOUT!' : 'TIME IS UP', [], $lang),
                ));
            }
        }
        if ($battle->kill !== null && $battle->death !== null) {
            $addItem(
                Yii::t('app-results', 'Kills / Deaths', [], $lang),
                sprintf('%d / %d', $battle->kill, $battle->death),
            );
            $addItem(
                Yii::t('app-results', 'Kill Ratio', [], $lang),
                $battle->kill_ratio === null
                    ? Yii::t('app', 'N/A', [], $lang)
                    : sprintf('%.2f', $battle->kill_ratio),
            );
        }
        if ($dl !== []) {
            $html .= '<dl>' . implode('', $dl) . '</dl>';
        }
        return $html !== '' ? $html : '<p>Splatlog</p>';
    }
}
