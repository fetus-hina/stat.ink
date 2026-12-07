<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Override;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\PrefixedKey;
use yii\base\Model;

use function array_keys;
use function array_merge;
use function array_reverse;
use function count;
use function sprintf;
use function usort;
use function version_compare;

use const SORT_DESC;

final class EntireWeapon2Form extends Model
{
    /**
     * @var array<string, string>|null
     */
    private ?array $termList = null;

    /** @var string|array<mixed>|null */
    public mixed $term = null;
    /** @var string|array<mixed>|null */
    public mixed $map = null;

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->term = $this->getDefaultTerm();
    }

    private function getDefaultTerm(): string
    {
        $latest = SplatoonVersion2::find()
            ->orderBy(['released_at' => SORT_DESC])
            ->limit(1)
            ->one();
        return $latest !== null ? PrefixedKey::join(PrefixedKey::VERSION, $latest->tag) : '';
    }

    #[Override]
    public function formName(): string
    {
        return 'filter';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['term', 'map'], 'string'],
            [['term'], 'in',
                'range' => array_keys($this->getTermList()),
            ],
            [['map'], 'exist', 'skipOnError' => true,
                'targetClass' => Map2::class,
                'targetAttribute' => 'key',
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'term' => 'Term',
            'map' => 'Map',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toQueryParams(string|false|null $formName = false): array
    {
        if ($formName === false) {
            $formName = $this->formName();
        }

        $ret = [];
        $push = static function (string $key, $value) use ($formName, &$ret): void {
            if (($formName ?? '') !== '') {
                $key = sprintf('%s[%s]', $formName, $key);
            }
            $ret[$key] = $value;
        };
        foreach ($this->attributes as $key => $value) {
            $push($key, $value);
        }
        return $ret;
    }

    /**
     * @return array<string, string>
     */
    public function getTermList(): array
    {
        if ($this->termList === null) {
            $this->termList = array_merge(
                ['' => Yii::t('app', 'Any Time')],
                $this->getVersionList(),
                $this->getMonthList(),
            );
        }
        return $this->termList;
    }

    /**
     * @return array<string, string>
     */
    private function getVersionList(): array
    {
        $result = [];
        $groups = SplatoonVersionGroup2::find()->with('versions')->all();
        usort(
            $groups,
            static fn (SplatoonVersionGroup2 $a, SplatoonVersionGroup2 $b): int => version_compare(
                (string)$b->tag,
                (string)$a->tag,
            ),
        );
        foreach ($groups as $group) {
            $versions = $group->versions;
            switch (count($versions)) {
                case 0:
                    break;

                case 1:
                    $version = $versions[0];
                    $result[PrefixedKey::join(PrefixedKey::VERSION, $version->tag)] = Yii::t('app', 'Version {0}', [
                        Yii::t('app-version2', $version->name),
                    ]);
                    break;

                default:
                    $result[PrefixedKey::join(PrefixedKey::VERSION_GROUP, $group->tag ?? '')] = Yii::t('app', 'Version {0}', [
                        Yii::t('app-version2', (string)$group->name),
                    ]);
                    usort(
                        $versions,
                        static fn (SplatoonVersion2 $a, SplatoonVersion2 $b): int => version_compare($b->tag, $a->tag),
                    );
                    $n = count($versions);
                    foreach ($versions as $i => $version) {
                        $result[PrefixedKey::join(PrefixedKey::VERSION, $version->tag)] = sprintf(
                            '%s %s',
                            $i === $n - 1 ? '┗' : '┣',
                            Yii::t('app', 'Version {0}', [
                                Yii::t('app-version2', $version->name),
                            ]),
                        );
                    }
                    break;
            }
        }
        return $result;
    }

    /**
     * @return array<string, string>
     */
    private function getMonthList(): array
    {
        $interval = new DateInterval('P1M');
        $date = new DateTimeImmutable()
            ->setTimezone(new DateTimeZone('Etc/UTC'))
            ->setDate(2017, 7, 1)
            ->setTime(0, 0, 0);
        $limit = new DateTimeImmutable()
            ->setTimezone(new DateTimeZone('Etc/UTC'))
            ->setTimestamp(DateTimeHelper::requestTime());
        // The keys are UTC year-months (matching stat_weapon2_use_count_per_month.year_month),
        // so the display labels must be rendered in UTC too — otherwise a user-local timezone
        // west of UTC would shift midnight back into the previous month.
        $formatter = clone Yii::$app->formatter;
        $formatter->timeZone = 'Etc/UTC';
        $result = [];
        for (; $date <= $limit; $date = $date->add($interval)) {
            $result[$date->format('Y-m')] = $formatter->asDate($date, Yii::t('app', 'MMMM y'));
        }
        return array_reverse($result, true);
    }
}
