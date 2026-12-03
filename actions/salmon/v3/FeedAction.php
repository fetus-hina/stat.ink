<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\salmon\v3;

use DateTimeImmutable;
use DateTimeZone;
use Laminas\Feed\Writer\Feed as FeedWriter;
use Laminas\Feed\Writer\Version as FeedVersion;
use Override;
use Yii;
use app\components\helpers\CombinedBattles;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\FeedEntryContent;
use app\components\helpers\TypeHelper;
use app\components\i18n\Formatter;
use app\models\Salmon3;
use app\models\Salmon3FeedForm;
use app\models\SalmonPlayer3;
use app\models\SalmonTitle3;
use app\models\User;
use jp3cki\uuid\NS as UuidNS;
use jp3cki\uuid\Uuid;
use yii\base\Action;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;

use function array_filter;
use function array_map;
use function array_merge;
use function array_values;
use function implode;
use function rawurlencode;
use function sprintf;
use function strtotime;
use function substr;
use function trim;
use function vsprintf;

use const SORT_DESC;

final class FeedAction extends Action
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
        $input = Salmon3FeedForm::validateData(
            [
                'lang' => $request->get('lang'),
                'screen_name' => $request->get('screen_name'),
                'type' => $request->get('type'),
            ],
        );
        if ($input->hasErrors()) {
            $resp->format = 'json';
            $resp->statusCode = 404;
            $resp->statusText = 'Not Found';
            return ['error' => $input->getErrors()];
        }

        $lang = TypeHelper::string($input->lang);
        $feedType = TypeHelper::string($input->type);

        $resp->format = 'raw';
        if (!$user = User::findOne(['screen_name' => $input->screen_name])) {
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
                FeedVersion::VERSION,
            ),
            Yii::$app->version,
            Url::home(true),
        );
        $feed->setTitle(
            Yii::t('app-salmon2', '{name}\'s Salmon Log', ['name' => $user->name], $lang),
        );
        $feed->setDescription(
            Yii::t('app-salmon2', '{name}\'s Salmon Log', ['name' => $user->name], $lang),
        );
        $feed->setId(
            Uuid::v5(
                UuidNS::url(),
                Url::to(['salmon-v3/index', 'screen_name' => $user->screen_name], true),
            )->formatAsUri(),
        );
        $feed->setLink(Url::to(['salmon-v3/index', 'screen_name' => $user->screen_name], true));
        // 複数の言語を持たすことはできなさげ
        foreach (['atom', 'rss'] as $type) {
            $feed->setFeedLink(
                Url::to(
                    ['salmon-v3/feed',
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
                'uri' => Url::to(['salmon-v3/index', 'screen_name' => $user->screen_name], true),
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
                    ['term' => 'サーモンラン'],
                ]
                : [
                    ['term' => 'Game'],
                    ['term' => 'Splatoon'],
                    ['term' => 'Salmon Run'],
                ],
        );

        // The jobs that know when they started are in the order of the index on (user_id, start_at, id),
        // the few that do not are fetched separately and both are merged by CombinedBattles::getPlayedAt()
        $query = Salmon3::find()
            ->andWhere([
                'user_id' => $user->id,
                'is_deleted' => false,
            ])
            ->with([
                'bigStage',
                'failReason',
                'kingSalmonid',
                'salmonPlayer3s',
                'salmonPlayer3s.special',
                'stage',
                'titleAfter',
                'titleBefore',
                'user',
            ])
            ->limit(50);
        $models = FeedEntryContent::latestByPlayedAt(
            array_merge(
                (clone $query)
                    ->andWhere(['not', ['start_at' => null]])
                    ->orderBy(['start_at' => SORT_DESC, 'id' => SORT_DESC])
                    ->all(),
                (clone $query)
                    ->andWhere(['start_at' => null])
                    ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
                    ->all(),
            ),
            50,
        );
        foreach ($models as $model) {
            $entry = $feed->createEntry();
            $entry->addAuthor([
                'name' => $user->name,
                'uri' => Url::to(['salmon-v3/index', 'screen_name' => $user->screen_name], true),
            ]);
            $entry->setDateCreated(TypeHelper::int(CombinedBattles::getPlayedAt($model)));
            $entry->setDateModified(TypeHelper::int(strtotime($model->updated_at)));
            $entry->setId(
                Uuid::v5(
                    UuidNS::url(),
                    Url::to(
                        ['salmon-v3/view',
                            'screen_name' => $user->screen_name,
                            'battle' => $model->uuid,
                        ],
                        true,
                    ),
                )->formatAsUri(),
            );
            $entry->setLink(
                Url::to(
                    [
                        'salmon-v3/view',
                        'screen_name' => $user->screen_name,
                        'battle' => $model->uuid,
                    ],
                    true,
                ),
            );
            $entry->setTitle($this->makeEntryTitle($model, $lang));
            $items = $this->makeEntryItems($model, $lang);
            $entry->setDescription(FeedEntryContent::summary($items) ?: 'Salmon Run');
            $entry->setContent($this->makeEntryContent($model, $lang, $items));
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

    private function makeEntryTitle(Salmon3 $model, string $lang): string
    {
        $result = [];
        if ($model->clear_waves !== null) {
            $cleared = $model->is_eggstra_work
                ? $model->clear_waves >= 5
                : $model->clear_waves >= 3;
            if ($cleared) {
                $result[] = Yii::t('app-salmon2', 'Cleared', [], $lang);
            } else {
                $result[] = Yii::t('app-salmon2', 'Failed in wave {waveNumber}', [
                    'waveNumber' => $model->clear_waves + 1,
                ], $lang);
                if ($model->failReason) {
                    $result[] = Yii::t('app-salmon2', $model->failReason->name, [], $lang);
                }
            }
        }

        $stageName = $this->getStageName($model, $lang);
        $jobLabel = $this->getJobLabel($model, $lang);

        return vsprintf('%s - %s (#%s)', [
            implode(' / ', array_map(TypeHelper::string(...), ArrayHelper::toFlatten([
                $jobLabel,
                $stageName ?? '?',
                $result ?: '?',
            ]))),
            $model->user->name,
            substr($model->uuid, 0, 8),
        ]);
    }

    /**
     * @param list<array{string, string|null}> $items
     */
    private function makeEntryContent(Salmon3 $model, string $lang, array $items): string
    {
        $html = '';
        $imageUrl = $this->getEntryImageUrl($model, $lang);
        // The img tag is written by hand: Html::img() omits the slash of the void element, and the
        // Atom renderer of laminas-feed loads the content as XML (unless ext-tidy is loaded)
        if ($imageUrl !== null) {
            $html .= Html::tag('p', sprintf('<img src="%s" />', Html::encode($imageUrl)));
        }

        $html .= FeedEntryContent::definitionList($items);
        return $html ?: '<p>Salmon Run</p>';
    }

    /**
     * @return list<array{string, string|null}>
     */
    private function makeEntryItems(Salmon3 $model, string $lang): array
    {
        $fmt = Yii::createObject([
            'class' => Formatter::class,
            'language' => $lang,
            'locale' => $lang,
        ]);

        $integer = static fn (?int $value): ?string => $value === null ? null : $fmt->asInteger($value);
        $me = $this->getMyPlayer($model);

        return [
            [Yii::t('app', 'Stage', [], $lang), $this->getStageName($model, $lang)],
            [
                Yii::t('app-salmon2', 'Hazard Level', [], $lang),
                $model->danger_rate === null
                    ? null
                    : sprintf('%s%%', $fmt->asInteger((int)$model->danger_rate)),
            ],
            [Yii::t('app-results', 'Result', [], $lang), $this->getResult($model, $fmt, $lang)],
            [Yii::t('app', 'Title', [], $lang), $this->getTitle($model, $fmt, $lang)],
            [Yii::t('app-salmon2', 'Team total Golden Eggs', [], $lang), $integer($model->golden_eggs)],
            [Yii::t('app-salmon2', 'Team total Power Eggs', [], $lang), $integer($model->power_eggs)],
            [
                Yii::t('app', 'Special', [], $lang),
                $me?->special ? Yii::t('app-special3', $me->special->name, [], $lang) : null,
            ],
            [Yii::t('app-salmon2', 'Golden Eggs', [], $lang), $integer($me?->golden_eggs)],
            [Yii::t('app-salmon2', 'Power Eggs', [], $lang), $integer($me?->power_eggs)],
            [Yii::t('app-salmon2', 'Rescues', [], $lang), $integer($me?->rescue)],
            [Yii::t('app-salmon2', 'Deaths', [], $lang), $integer($me?->rescued)],
        ];
    }

    /**
     * Returns the result such as "Cleared / ✓: Cohozuna" or "Failed in wave 2 / Wipe out!"
     */
    private function getResult(Salmon3 $model, Formatter $fmt, string $lang): ?string
    {
        if ($model->clear_waves === null) {
            return null;
        }

        if ($model->clear_waves < ($model->is_eggstra_work ? 5 : 3)) {
            $result = [
                Yii::t('app-salmon2', 'Failed in wave {waveNumber}', [
                    'waveNumber' => $fmt->asInteger($model->clear_waves + 1),
                ], $lang),
            ];
            if ($model->failReason) {
                $result[] = Yii::t('app-salmon2', $model->failReason->name, [], $lang);
            }

            return implode(' / ', $result);
        }

        $result = [Yii::t('app-salmon2', 'Cleared', [], $lang)];
        if (!$model->is_eggstra_work && $model->kingSalmonid) {
            $result[] = vsprintf('%s: %s', [
                $model->clear_extra === null
                    ? '?'
                    : Yii::t('app-salmon2', $model->clear_extra ? '✓' : '✘', [], $lang),
                Yii::t('app-salmon-boss3', $model->kingSalmonid->name, [], $lang),
            ]);
        }

        return implode(' / ', $result);
    }

    /**
     * Returns the title before and after the job such as "Eggsecutive VP 999 → Eggsecutive VP 999"
     */
    private function getTitle(Salmon3 $model, Formatter $fmt, string $lang): ?string
    {
        if (!$model->titleBefore && !$model->titleAfter) {
            return null;
        }

        $title = static fn (?SalmonTitle3 $title, ?int $exp): string => $title === null
            ? '?'
            : trim(vsprintf('%s %s', [
                Yii::t('app-salmon-title3', $title->name, [], $lang),
                $exp === null ? '' : $fmt->asInteger($exp),
            ]));

        return vsprintf('%s → %s', [
            $title($model->titleBefore, $model->title_exp_before),
            $title($model->titleAfter, $model->title_exp_after),
        ]);
    }

    private function getEntryImageUrl(Salmon3 $model, string $lang): ?string
    {
        if (ArrayHelper::getValue(Yii::$app->params, 'useS3ImgGen')) {
            return vsprintf('https://s3-img-gen.stats.ink/salmon/%s/%s.jpg', [
                rawurlencode($lang),
                rawurlencode($model->uuid),
            ]);
        }

        return null;
    }

    private function getStageName(Salmon3 $model, string $lang): ?string
    {
        $stage = $model->is_big_run ? $model->bigStage : $model->stage;
        return $stage
            ? Yii::t('app-map3', $stage->name, [], $lang)
            : null;
    }

    private function getJobLabel(Salmon3 $model, string $lang): string
    {
        if ($model->is_eggstra_work) {
            return Yii::t('app-salmon3', 'Eggstra Work', [], $lang);
        }
        if ($model->is_big_run) {
            return Yii::t('app-salmon3', 'Big Run', [], $lang);
        }
        return Yii::t('app-salmon2', 'Salmon Run', [], $lang);
    }

    private function getMyPlayer(Salmon3 $model): ?SalmonPlayer3
    {
        $players = array_values(array_filter(
            $model->salmonPlayer3s,
            static fn (SalmonPlayer3 $p): bool => (bool)$p->is_me,
        ));
        return $players[0] ?? null;
    }
}
