<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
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
use app\components\helpers\TypeHelper;
use app\models\Battle3;
use app\models\User;
use app\models\User3FeedForm;
use jp3cki\uuid\NS as UuidNS;
use jp3cki\uuid\Uuid;
use yii\base\Action;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;

use function array_map;
use function implode;
use function rawurlencode;
use function sprintf;
use function strtotime;
use function substr;
use function vsprintf;

use const SORT_DESC;

final class User3Action extends Action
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
        $model = User3FeedForm::validateData(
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

        if (!$user = User::findOne(['screen_name' => $model->screen_name])) {
            $resp->format = 'json';
            $resp->statusCode = 500;
            $resp->statusText = 'Internal Server Error';
            return ['error' => 'something happend'];
        }

        $now = new DateTimeImmutable()
            ->setTimeZone(new DateTimeZone('Etc/UTC'))
            ->setTimestamp(DateTimeHelper::requestTime());

        $feed = new FeedWriter();
        $feed->setGenerator(
            sprintf(
                '%s/%s %s/%s',
                Yii::$app->name,
                Yii::$app->version,
                'Laminas-Feed-Writer',
                Version::VERSION,
            ),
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
                Url::to(['show-v3/user', 'screen_name' => $user->screen_name], true),
            )->formatAsUri(),
        );
        $feed->setLink(
            Url::to(['show-v3/user', 'screen_name' => $user->screen_name], true),
        );
        // 複数の言語を持たすことはできなさげ
        foreach (['atom', 'rss'] as $type) {
            $feed->setFeedLink(
                Url::to(
                    ['feed/user-v3',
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
                'uri' => Url::to(['show-v3/user', 'screen_name' => $user->screen_name], true),
            ],
        ]);
        $feed->setCopyright(
            sprintf('Copyright (C) 2015-%s AIZAWA Hina', $now->format('Y')),
        );
        $feed->setLanguage($lang);
        $feed->setEncoding('UTF-8');
        $feed->setDateModified((int)$now->getTimestamp());
        $feed->setLastBuildDate((int)$now->getTimestamp());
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

        $battles = Battle3::find()
            ->with([
                'battleImageJudge3',
                'battleImageResult3',
                'lobby',
                'map',
                'rule',
                'weapon',
                'rankBefore',
                'rankAfter',
                'result',
            ])
            ->andWhere([
                'user_id' => $user->id,
                'is_deleted' => false,
            ])
            ->orderBy(['start_at' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(50)
            ->all();

        foreach ($battles as $battle) {
            $entry = $feed->createEntry();
            $entry->addAuthor([
                'name' => $user->name,
                'uri' => Url::to(
                    ['show-v3/user',
                        'screen_name' => $user->screen_name,
                    ],
                    true,
                ),
            ]);
            $entry->setDateCreated(TypeHelper::int(strtotime($battle->start_at ?? $battle->created_at)));
            $entry->setDateModified(TypeHelper::int(strtotime($battle->updated_at)));
            $entry->setId(
                Uuid::v5(
                    UuidNS::url(),
                    Url::to(
                        ['show-v3/battle',
                            'screen_name' => $user->screen_name,
                            'battle' => $battle->uuid,
                        ],
                        true,
                    ),
                )->formatAsUri(),
            );
            $entry->setLink(
                Url::to(
                    [
                        'show-v3/battle',
                        'screen_name' => $user->screen_name,
                        'battle' => $battle->uuid,
                    ],
                    true,
                ),
            );
            $entry->setTitle(
                vsprintf('%s / %s / %s - %s (#%s)', [
                    $battle->rule
                        ? Yii::t('app-rule3', $battle->rule->name, [], $lang)
                        : '???',
                    $battle->map
                        ? Yii::t('app-map3', $battle->map->name, [], $lang)
                        : '???',
                    $battle->result?->is_win === null
                        ? '???'
                        : Yii::t('app-results', $battle->result->is_win ? 'Won' : 'Lost', [], $lang),
                    $user->name,
                    substr($battle->uuid, 0, 8),
                ]),
            );
            $entry->setContent($this->makeEntryContent($battle, $lang));
            $feed->addEntry($entry);
        }

        $contentType = [
            'atom' => 'application/atom+xml; charset=UTF-8',
            'rss' => 'application/rss+xml; charset=UTF-8',
        ];
        $resp->format = 'raw';
        $resp->headers->set(
            'Content-Type',
            $contentType[$feedType] ?? 'text/xml; charset=UTF-8',
        );
        return $feed->export($feedType);
    }

    protected function makeEntryContent(Battle3 $battle, string $lang): string
    {
        $html = '';
        $imageUrls = $this->getEntryImageUrls($battle, $lang);
        // The img tags are written by hand: Html::img() omits the slash of the void element, and
        // the Atom renderer of laminas-feed loads the content as XML (unless ext-tidy is loaded)
        if ($imageUrls) {
            $html .= Html::tag('p', implode('', array_map(
                static fn (string $url): string => sprintf('<img src="%s" />', Html::encode($url)),
                $imageUrls,
            )));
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

        if ($battle->lobby) {
            $addTranslatedItem('Lobby', $battle->lobby->name, 'app-lobby3');
        }
        if ($battle->rule) {
            $addTranslatedItem('Mode', $battle->rule->name, 'app-rule3');
        }
        if ($battle->map) {
            $addTranslatedItem('Stage', $battle->map->name, 'app-map3');
        }
        if ($battle->weapon) {
            $addTranslatedItem('Weapon', $battle->weapon->name, 'app-weapon3');
        }
        if ($battle->rankBefore || $battle->rankAfter) {
            $addItem(
                Yii::t('app', 'Rank', [], $lang),
                sprintf(
                    '%s → %s',
                    $battle->rankBefore
                        ? sprintf(
                            '%s %s',
                            Yii::t('app-rank3', $battle->rankBefore->name, [], $lang),
                            $battle->rank_before_exp ?? '',
                        )
                        : '???',
                    $battle->rankAfter
                        ? sprintf(
                            '%s %s',
                            Yii::t('app-rank3', $battle->rankAfter->name, [], $lang),
                            $battle->rank_after_exp ?? '',
                        )
                        : '???',
                ),
            );
        }
        if ($battle->level_before !== null || $battle->level_after !== null) {
            $addItem(
                Yii::t('app', 'Level', [], $lang),
                sprintf(
                    '%s → %s',
                    $battle->level_before ?? '???',
                    $battle->level_after ?? '???',
                ),
            );
        }
        if ($battle->result) {
            $addItem(
                Yii::t('app-results', 'Result', [], $lang),
                Yii::t('app-results', $battle->result->is_win ? 'Won' : 'Lost', [], $lang),
            );
            if ($battle->is_knockout !== null) {
                $dl[] = Html::tag('dt', Html::encode(
                    Yii::t('app-results', $battle->is_knockout ? 'Knockout' : 'Time is up', [], $lang),
                ));
            }
        }
        if ($battle->kill !== null && $battle->death !== null) {
            $addItem(
                Yii::t('app-results', 'Kills / Deaths', [], $lang),
                sprintf('%d / %d', $battle->kill, $battle->death),
            );
        }
        if ($battle->assist !== null) {
            $addItem(Yii::t('app-results', 'Assist', [], $lang), (string)$battle->assist);
        }
        if ($battle->special !== null) {
            $addItem(Yii::t('app-results', 'Specials', [], $lang), (string)$battle->special);
        }
        if ($battle->inked !== null) {
            $addItem(Yii::t('app-results', 'Inked', [], $lang), sprintf('%dp', $battle->inked));
        }
        if ($dl) {
            $html .= Html::tag('dl', implode('', $dl));
        }
        return $html ?: '<p>Splatlog</p>';
    }

    /**
     * @return list<string>
     */
    private function getEntryImageUrls(Battle3 $battle, string $lang): array
    {
        $resultImage = $battle->battleImageResult3;
        $judgeImage = $battle->battleImageJudge3;
        if ($resultImage || $judgeImage) {
            $urls = [];
            if ($resultImage) {
                $urls[] = Url::to('@imageurl/' . $resultImage->filename, true);
            }
            if ($judgeImage) {
                $urls[] = Url::to('@imageurl/' . $judgeImage->filename, true);
            }
            return $urls;
        }

        if (ArrayHelper::getValue(Yii::$app->params, 'useS3ImgGen')) {
            return [
                vsprintf('https://s3-img-gen.stats.ink/results/%s/%s.jpg', [
                    rawurlencode($lang),
                    rawurlencode($battle->uuid),
                ]),
            ];
        }

        return [];
    }
}
