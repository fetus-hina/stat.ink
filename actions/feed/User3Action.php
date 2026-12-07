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
use app\components\helpers\CombinedBattles;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\FeedEntryContent;
use app\components\helpers\TypeHelper;
use app\components\i18n\Formatter;
use app\models\Battle3;
use app\models\Rank3;
use app\models\User;
use app\models\User3FeedForm;
use jp3cki\uuid\NS as UuidNS;
use jp3cki\uuid\Uuid;
use yii\base\Action;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;

use function array_filter;
use function array_map;
use function array_merge;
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

        // The battles that know when they ended are in the order of the index on (user_id, end_at, id),
        // the few that do not are fetched separately and both are merged by CombinedBattles::getPlayedAt()
        $query = Battle3::find()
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
            ->limit(50);
        $battles = FeedEntryContent::latestByPlayedAt(
            array_merge(
                (clone $query)
                    ->andWhere(['not', ['end_at' => null]])
                    ->orderBy(['end_at' => SORT_DESC, 'id' => SORT_DESC])
                    ->all(),
                (clone $query)
                    ->andWhere(['end_at' => null])
                    ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
                    ->all(),
            ),
            50,
        );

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
            $entry->setDateCreated(TypeHelper::int(CombinedBattles::getPlayedAt($battle)));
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
            $entry->setTitle(FeedEntryContent::title($this->makeEntryTitle($battle, $user, $lang), $feedType));
            $items = $this->makeEntryItems($battle, $lang);
            $entry->setDescription(TypeHelper::nonEmptyStringOrNull(FeedEntryContent::summary($items)) ?? 'Splatlog');
            $entry->setContent($this->makeEntryContent($battle, $lang, $items));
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

    private function makeEntryTitle(Battle3 $battle, User $user, string $lang): string
    {
        return vsprintf('%s - %s (#%s)', [
            implode(' / ', array_filter(
                [
                    $battle->rule !== null
                        ? Yii::t('app-rule3', $battle->rule->name, [], $lang)
                        : '???',
                    $battle->map !== null
                        ? Yii::t('app-map3', $battle->map->name, [], $lang)
                        : '???',
                    $this->getResult($battle, $lang),
                ],
                static fn (?string $value): bool => $value !== null,
            )),
            $user->name,
            substr($battle->uuid, 0, 8),
        ]);
    }

    /**
     * @param list<array{string, string|null}> $items
     */
    protected function makeEntryContent(Battle3 $battle, string $lang, array $items): string
    {
        $html = '';
        $imageUrls = $this->getEntryImageUrls($battle, $lang);
        // The img tags are written by hand: Html::img() omits the slash of the void element, and
        // the Atom renderer of laminas-feed loads the content as XML (unless ext-tidy is loaded)
        if ($imageUrls !== []) {
            $html .= Html::tag('p', implode('', array_map(
                static fn (string $url): string => sprintf('<img src="%s" />', Html::encode($url)),
                $imageUrls,
            )));
        }

        $html .= FeedEntryContent::definitionList($items);
        return TypeHelper::nonEmptyStringOrNull($html) ?? '<p>Splatlog</p>';
    }

    /**
     * @return list<array{string, string|null}>
     */
    private function makeEntryItems(Battle3 $battle, string $lang): array
    {
        $fmt = Yii::createObject([
            'class' => Formatter::class,
            'language' => $lang,
            'locale' => $lang,
            'nullDisplay' => '?',
        ]);

        $translate = static fn (string $category, ?string $message): ?string => $message === null
            ? null
            : Yii::t($category, $message, [], $lang);

        return [
            [Yii::t('app', 'Lobby', [], $lang), $translate('app-lobby3', $battle->lobby?->name)],
            [Yii::t('app', 'Mode', [], $lang), $translate('app-rule3', $battle->rule?->name)],
            [Yii::t('app', 'Stage', [], $lang), $translate('app-map3', $battle->map?->name)],
            [Yii::t('app', 'Weapon', [], $lang), $translate('app-weapon3', $battle->weapon?->name)],
            [Yii::t('app', 'Rank', [], $lang), $this->getRank($battle, $fmt, $lang)],
            [
                Yii::t('app', 'X Power', [], $lang),
                self::getPowerChange($fmt, $battle->x_power_before, $battle->x_power_after),
            ],
            [
                Yii::t('app-show-v3', 'Anarchy Power', [], $lang),
                self::getPowerChange($fmt, $battle->bankara_power_before, $battle->bankara_power_after),
            ],
            [
                Yii::t('app', 'Splatfest Power', [], $lang),
                $battle->fest_power === null ? null : $fmt->asPower($battle->fest_power),
            ],
            [
                Yii::t('app', 'Challenge Power', [], $lang),
                $battle->event_power === null ? null : $fmt->asPower($battle->event_power),
            ],
            [
                Yii::t('app-show-v3', 'Series Weapon Power', [], $lang),
                self::getPowerChange($fmt, $battle->series_weapon_power_before, $battle->series_weapon_power_after),
            ],
            [
                Yii::t('app', 'Level', [], $lang),
                $battle->level_before === null && $battle->level_after === null
                    ? null
                    : sprintf('%s → %s', $battle->level_before ?? '???', $battle->level_after ?? '???'),
            ],
            [Yii::t('app-results', 'Result', [], $lang), $this->getResult($battle, $lang)],
            [
                Yii::t('app-battle', 'Final Count', [], $lang),
                $battle->our_team_count === null || $battle->their_team_count === null
                    ? null
                    : vsprintf('%s - %s', [
                        $fmt->asInteger($battle->our_team_count),
                        $fmt->asInteger($battle->their_team_count),
                    ]),
            ],
            [Yii::t('app-battle', 'Team Inked', [], $lang), self::getTeamPercents($battle, $fmt)],
            [
                Yii::t('app-results', 'Kills / Deaths', [], $lang),
                $battle->kill === null || $battle->death === null
                    ? null
                    : sprintf('%d / %d', $battle->kill, $battle->death),
            ],
            [
                Yii::t('app-results', 'Assist', [], $lang),
                $battle->assist === null ? null : (string)$battle->assist,
            ],
            [
                Yii::t('app-results', 'Specials', [], $lang),
                $battle->special === null ? null : (string)$battle->special,
            ],
            [
                Yii::t('app-results', 'Inked', [], $lang),
                $battle->inked === null ? null : sprintf('%dp', $battle->inked),
            ],
        ];
    }

    private function getRank(Battle3 $battle, Formatter $fmt, string $lang): ?string
    {
        $change = match (true) {
            ($battle->rank_exp_change ?? 0) === 0 => null,
            $battle->rank_exp_change > 0 => '+' . $fmt->asInteger($battle->rank_exp_change),
            default => '-' . $fmt->asInteger(-$battle->rank_exp_change),
        };
        $change = $change === null ? null : Yii::t('app-battle', '{point}p', ['point' => $change], $lang);

        if ($battle->rankBefore === null && $battle->rankAfter === null) {
            return $change;
        }

        $rank = sprintf(
            '%s → %s',
            self::formatRank($battle->rankBefore, $battle->rank_before_s_plus, $battle->rank_before_exp, $fmt, $lang),
            self::formatRank($battle->rankAfter, $battle->rank_after_s_plus, $battle->rank_after_exp, $fmt, $lang),
        );

        return $change === null ? $rank : "{$rank} ({$change})";
    }

    /**
     * Returns the rank such as "S+12 (345p)" or "A- (100p)" as the Rank widget renders it
     */
    private static function formatRank(?Rank3 $rank, ?int $sPlus, ?int $exp, Formatter $fmt, string $lang): string
    {
        if ($rank === null) {
            return '???';
        }

        $name = Yii::t('app-rank3', $rank->name, [], $lang);
        if ($rank->key === 's+' && $sPlus !== null) {
            $name .= (string)$sPlus;
        }

        return $exp === null
            ? $name
            : sprintf('%s (%s)', $name, Yii::t('app-battle', '{point}p', ['point' => $fmt->asInteger($exp)], $lang));
    }

    /**
     * Returns the power before and after the battle, or only one when it did not change or the
     * other is not known
     */
    private static function getPowerChange(Formatter $fmt, ?string $before, ?string $after): ?string
    {
        // The powers are compared as they are shown, as the difference of floats is not exact
        $before = $before === null ? null : $fmt->asPower($before);
        $after = $after === null ? null : $fmt->asPower($after);
        if ($before === null || $after === null || $before === $after) {
            return $before ?? $after;
        }

        return "{$before} → {$after}";
    }

    /**
     * Returns the inked percentages of the teams, with the third team in Tricolor Turf War
     */
    private static function getTeamPercents(Battle3 $battle, Formatter $fmt): ?string
    {
        if ($battle->our_team_percent === null || $battle->their_team_percent === null) {
            return null;
        }

        return implode(' - ', array_map(
            static fn (string $percent): string => $fmt->asPercent((float)$percent / 100, 1),
            array_filter([
                $battle->our_team_percent,
                $battle->their_team_percent,
                $battle->third_team_percent,
            ], static fn (?string $percent): bool => $percent !== null),
        ));
    }

    /**
     * Returns the result such as "Won (Knockout)", or null if it is not known
     */
    private function getResult(Battle3 $battle, string $lang): ?string
    {
        if ($battle->result === null) {
            return null;
        }

        $result = Yii::t('app-results', $battle->result->name, [], $lang);
        return match ($battle->is_knockout) {
            true => sprintf('%s (%s)', $result, Yii::t('app-results', 'Knockout', [], $lang)),
            false => sprintf('%s (%s)', $result, Yii::t('app-results', 'Time is up', [], $lang)),
            null => $result,
        };
    }

    /**
     * @return list<string>
     */
    private function getEntryImageUrls(Battle3 $battle, string $lang): array
    {
        $resultImage = $battle->battleImageResult3;
        $judgeImage = $battle->battleImageJudge3;
        if ($resultImage !== null || $judgeImage !== null) {
            $urls = [];
            if ($resultImage !== null) {
                $urls[] = Url::to('@imageurl/' . $resultImage->filename, true);
            }
            if ($judgeImage !== null) {
                $urls[] = Url::to('@imageurl/' . $judgeImage->filename, true);
            }
            return $urls;
        }

        if (ArrayHelper::getValue(Yii::$app->params, 'useS3ImgGen') === true) {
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
