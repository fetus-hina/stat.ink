<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use IntlChar;
use Override;
use RuntimeException;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\Ability2;
use app\models\DeathReason2;
use app\models\Map2;
use app\models\SalmonBoss2;
use app\models\SalmonEvent2;
use app\models\SalmonMainWeapon2;
use app\models\SalmonMap2;
use app\models\SalmonSpecial2;
use app\models\SalmonTitle2;
use app\models\SalmonWaterLevel2;
use app\models\Weapon2;
use app\models\WeaponCategory2;
use app\models\WeaponType2;
use yii\console\Controller;
use yii\helpers\StringHelper;

use function array_filter;
use function array_map;
use function array_reduce;
use function array_values;
use function file_get_contents;
use function file_put_contents;
use function grapheme_extract;
use function implode;
use function max;
use function ob_get_clean;
use function ob_start;
use function preg_last_error_msg;
use function preg_replace_callback;
use function preg_split;
use function rtrim;
use function sprintf;
use function str_repeat;
use function str_starts_with;
use function strnatcasecmp;
use function usort;

use const GRAPHEME_EXTR_MAXCHARS;
use const SORT_ASC;
use const SORT_DESC;

final class Api2MarkdownController extends Controller
{
    #[Override]
    public $defaultAction = 'update';

    public function actionUpdate(): int
    {
        $status = 0;
        $status |= $this->actionUpdateBattle();
        $status |= $this->actionUpdateSalmon();
        return $status === 0 ? 0 : 1;
    }

    public function actionUpdateBattle(): int
    {
        // {{{
        $path = Yii::getAlias('@app/doc/api-2/post-battle.md');

        $actionMap = [
            'ability' => $this->actionAbility(...),
            'death' => $this->actionDeathReason(...),
            'stage' => $this->actionStage(...),
            'weapon' => $this->actionWeapon(...),
        ];

        $markdown = preg_replace_callback(
            '/(?<start><!--replace:(?<kind>[\w-]+)-->)(?<oldvalue>.*?)(?<end><!--endreplace-->)/us',
            function (array $match) use ($actionMap): string {
                $kind = $match['kind'];
                if (!isset($actionMap[$kind])) {
                    $this->stderr('Unknown kind of replace tag: ' . $kind . "\n");
                    exit(1);
                }

                ob_start();
                $status = $actionMap[$kind]();
                $repl = TypeHelper::string(ob_get_clean());
                if ($status !== 0) {
                    exit($status);
                }
                return $match['start'] . "\n" . rtrim($repl) . "\n" . $match['end'];
            },
            TypeHelper::string(file_get_contents($path)),
        );
        file_put_contents($path, $markdown);
        echo "Updated $path\n";
        return 0;
        // }}}
    }

    public function actionUpdateSalmon(): int
    {
        // {{{
        $path = Yii::getAlias('@app/doc/api-2/post-salmon.md');

        $actionMap = [
            'boss' => $this->actionSalmonBoss(...),
            'event' => $this->actionSalmonEvent(...),
            'special' => $this->actionSalmonSpecial(...),
            'stage' => $this->actionSalmonStage(...),
            'title' => $this->actionSalmonTitle(...),
            'water-level' => $this->actionSalmonWaterLevel(...),
            'weapon' => $this->actionSalmonWeapon(...),
        ];

        $markdown = preg_replace_callback(
            '/(?<start><!--replace:(?<kind>[\w-]+)-->)(?<oldvalue>.*?)(?<end><!--endreplace-->)/us',
            function (array $match) use ($actionMap): string {
                $kind = $match['kind'];
                if (!isset($actionMap[$kind])) {
                    $this->stderr('Unknown kind of replace tag: ' . $kind . "\n");
                    exit(1);
                }

                ob_start();
                $status = $actionMap[$kind]();
                $repl = TypeHelper::string(ob_get_clean());
                if ($status !== 0) {
                    exit($status);
                }
                return $match['start'] . "\n" . rtrim($repl) . "\n" . $match['end'];
            },
            TypeHelper::string(file_get_contents($path)),
        );
        file_put_contents($path, $markdown);
        echo "Updated $path\n";
        return 0;
        // }}}
    }

    public function actionWeapon(): int
    {
        // {{{
        /** @var array<string, string|list<string>> $compats */
        $compats = [
            'maneuver_collabo' => 'manueuver_collabo',
            'maneuver' => 'manueuver',
            'pablo_hue' => 'publo_hue', // issue #301
        ];
        $data = [
            [
                '指定文字列<br>Key String',
                'イカリング<br>SplatNet',
                'ブキ<br>Weapon Name',
                '備考<br>Remarks',
            ],
        ];
        $categories = WeaponCategory2::find()
            ->orderBy(['id' => SORT_ASC])
            ->all();
        foreach ($categories as $category) {
            $types = WeaponType2::find()
                ->andWhere(['category_id' => $category->id])
                ->orderBy([
                    'category_id' => SORT_ASC,
                    'rank' => SORT_ASC,
                ])
                ->all();
            foreach ($types as $type) {
                $weapons = Weapon2::find()
                    ->andWhere(['type_id' => $type->id])
                    ->orderBy(['key' => SORT_ASC])
                    ->all();
                foreach ($weapons as $weapon) {
                    $remarks = [];
                    if (isset($compats[$weapon->key])) {
                        $remarks[] = sprintf(
                            '互換性のため %s も受け付けます',
                            implode(', ', array_map(
                                static fn (string $value): string => '`' . $value . '`',
                                (array)$compats[$weapon->key],
                            )),
                        );
                        $remarks[] = sprintf(
                            'Also accepts %s for compatibility',
                            implode(', ', array_map(
                                static fn (string $value): string => '`' . $value . '`',
                                (array)$compats[$weapon->key],
                            )),
                        );
                    }
                    $data[] = [
                        sprintf('`%s`', $weapon->key),
                        $weapon->splatnet !== null ? sprintf('`%d`', $weapon->splatnet) : '',
                        implode('<br>', [
                            Yii::t('app-weapon2', $weapon->name, [], 'ja-JP'),
                            $weapon->name,
                        ]),
                        implode('<br>', $remarks),
                    ];
                }
            }
        }
        echo self::createTable($data);
        return 0;
        // }}}
    }

    public function actionStage(): int
    {
        // {{{
        /** @var array<string, string|list<string>> $compats */
        $compats = [
            'kombu' => 'combu',
        ];
        /** @var array<string, list<string>> $remarks */
        $remarks = [
        ];
        $maps = Map2::find()->all();
        usort($maps, static function (Map2 $a, Map2 $b): int {
            if ($a->key === $b->key) {
                return 0;
            } elseif (
                str_starts_with($a->key, 'mystery') &&
                !str_starts_with($b->key, 'mystery')
            ) {
                return 1;
            } elseif (
                !str_starts_with($a->key, 'mystery') &&
                str_starts_with($b->key, 'mystery')
            ) {
                return -1;
            } else {
                return strnatcasecmp($a->key, $b->key);
            }
        });

        $data = [
            [
                '指定文字列<br>Key String',
                'イカリング<br>SplatNet',
                'ステージ<br>Stage Name',
                '備考<br>Remarks',
            ],
        ];
        foreach ($maps as $map) {
            // {{{
            $colRemarks = $remarks[$map->key] ?? [];
            if (isset($compats[$map->key])) {
                $colRemarks[] = sprintf(
                    '互換性のため %s も受け付けます',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$map->key],
                    )),
                );
                $colRemarks[] = sprintf(
                    'Also accepts %s for compatibility',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$map->key],
                    )),
                );
            }
            $data[] = [
                sprintf('`%s`', $map->key),
                $map->splatnet !== null ? sprintf('`%d`', $map->splatnet) : '',
                implode('<br>', [
                    Yii::t('app-map2', $map->name, [], 'ja-JP'),
                    $map->name,
                ]),
                implode('<br>', $colRemarks),
            ];
            // }}}
        }
        echo self::createTable($data);
        return 0;
        // }}}
    }

    public function actionAbility(): int
    {
        // {{{
        /** @var array<string, string|list<string>> $compats */
        $compats = [];
        /** @var array<string, list<string>> $remarks */
        $remarks = [];
        $abilities = Ability2::find()->orderBy(['key' => SORT_ASC])->all();

        $data = [
            [
                '指定文字列<br>Key String',
                'イカリング<br>SplatNet',
                'ギアパワー<br>Ability Name',
                '備考<br>Remarks',
            ],
        ];
        foreach ($abilities as $ability) {
            // {{{
            $colRemarks = $remarks[$ability->key] ?? [];
            if (isset($compats[$ability->key])) {
                $colRemarks[] = sprintf(
                    '互換性のため %s も受け付けます',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$ability->key],
                    )),
                );
                $colRemarks[] = sprintf(
                    'Also accepts %s for compatibility',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$ability->key],
                    )),
                );
            }
            $data[] = [
                sprintf('`%s`', $ability->key),
                $ability->splatnet !== null ? sprintf('`%d`', $ability->splatnet) : '',
                implode('<br>', [
                    Yii::t('app-ability2', $ability->name, [], 'ja-JP'),
                    $ability->name,
                ]),
                implode('<br>', $colRemarks),
            ];
            // }}}
        }
        echo self::createTable($data);
        return 0;
        // }}}
    }

    public function actionDeathReason(): int
    {
        // {{{
        $db = Yii::$app->db;
        $typeOrder = sprintf('(CASE {{death_reason_type2}}.[[key]] %s END)', implode(' ', [
            sprintf('WHEN %s THEN 0', $db->quoteValue('oob')),
            sprintf('WHEN %s THEN 1', $db->quoteValue('hoko')),
            sprintf('WHEN %s THEN 2', $db->quoteValue('gadget')),
            sprintf('WHEN %s THEN 3', $db->quoteValue('sub')),
            sprintf('WHEN %s THEN 4', $db->quoteValue('special')),
        ]));
        $reasons = DeathReason2::find()
            ->innerJoinWith('type')
            ->andWhere(['death_reason2.weapon_id' => null])
            ->orderBy([
                $typeOrder => SORT_ASC,
                'death_reason2.key' => SORT_ASC,
            ])
            ->all();

        $data = [
            [
                '指定文字列<br>Key String',
                '死因<br>Death Reason',
            ],
        ];
        foreach ($reasons as $reason) {
            // {{{
            $data[] = [
                sprintf('`%s`', $reason->key),
                implode('<br>', [
                    $reason->getTranslatedName('ja-JP'),
                    $reason->name,
                ]),
            ];
            // }}}
        }
        echo self::createTable($data);
        return 0;
        // }}}
    }

    public function actionSalmonTitle(): int
    {
        // {{{
        /** @var array<string, string|list<string>> $compats */
        $compats = [];
        /** @var array<string, list<string>> $remarks */
        $remarks = [];
        $titles = SalmonTitle2::find()->orderBy(['id' => SORT_ASC])->all();

        $data = [
            [
                '指定文字列<br>Key String',
                'イカリング<br>SplatNet',
                '名前<br>Name',
                '備考<br>Remarks',
            ],
        ];
        foreach ($titles as $title) {
            // {{{
            $colRemarks = $remarks[$title->key] ?? [];
            if (isset($compats[$title->key])) {
                $colRemarks[] = sprintf(
                    '互換性のため %s も受け付けます',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$title->key],
                    )),
                );
                $colRemarks[] = sprintf(
                    'Also accepts %s for compatibility',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$title->key],
                    )),
                );
            }
            $data[] = [
                sprintf('`%s`', $title->key),
                $title->splatnet !== null ? sprintf('`%d`', $title->splatnet) : '',
                implode('<br>', [
                    Yii::t('app-salmon-title2', $title->name, [], 'ja-JP'),
                    $title->name,
                ]),
                implode('<br>', $colRemarks),
            ];
            // }}}
        }
        echo self::createTable($data);
        return 0;
        // }}}
    }

    public function actionSalmonBoss(): int
    {
        // {{{
        /** @var array<string, string|list<string>> $compats */
        $compats = [];
        /** @var array<string, list<string>> $remarks */
        $remarks = [];
        $titles = SalmonBoss2::find()->orderBy(['key' => SORT_ASC])->all();

        $data = [
            [
                '指定文字列<br>Key String',
                'イカリング<br>SplatNet',
                '名前<br>Name',
                '備考<br>Remarks',
            ],
        ];
        foreach ($titles as $title) {
            // {{{
            $colRemarks = $remarks[$title->key] ?? [];
            if (isset($compats[$title->key])) {
                $colRemarks[] = sprintf(
                    '互換性のため %s も受け付けます',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$title->key],
                    )),
                );
                $colRemarks[] = sprintf(
                    'Also accepts %s for compatibility',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$title->key],
                    )),
                );
            }
            $data[] = [
                sprintf('`%s`', $title->key),
                implode('<br>', array_filter([
                    $title->splatnet !== null
                        ? sprintf('`%d`', $title->splatnet)
                        : false,
                    $title->splatnet_str !== null
                        ? sprintf('`%s`', $title->splatnet_str)
                        : false,
                ])),
                implode('<br>', [
                    Yii::t('app-salmon-boss2', $title->name, [], 'ja-JP'),
                    $title->name,
                ]),
                implode('<br>', $colRemarks),
            ];
            // }}}
        }
        echo self::createTable($data);
        return 0;
        // }}}
    }

    public function actionSalmonWaterLevel(): int
    {
        // {{{
        /** @var array<string, string|list<string>> $compats */
        $compats = [];
        /** @var array<string, list<string>> $remarks */
        $remarks = [];
        $rows = SalmonWaterLevel2::find()->orderBy(['id' => SORT_ASC])->all();

        $data = [
            [
                '指定文字列<br>Key String',
                'イカリング<br>SplatNet',
                '名前<br>Name',
                '備考<br>Remarks',
            ],
        ];
        foreach ($rows as $row) {
            // {{{
            $colRemarks = $remarks[$row->key] ?? [];
            if (isset($compats[$row->key])) {
                $colRemarks[] = sprintf(
                    '互換性のため %s も受け付けます',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$row->key],
                    )),
                );
                $colRemarks[] = sprintf(
                    'Also accepts %s for compatibility',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$row->key],
                    )),
                );
            }
            $data[] = [
                sprintf('`%s`', $row->key),
                sprintf('`%s`', $row->splatnet),
                implode('<br>', [
                    Yii::t('app-salmon-tide2', $row->name, [], 'ja-JP'),
                    $row->name,
                ]),
                implode('<br>', $colRemarks),
            ];
            // }}}
        }
        echo self::createTable($data);
        return 0;
        // }}}
    }

    public function actionSalmonEvent(): int
    {
        // {{{
        /** @var array<string, string|list<string>> $compats */
        $compats = [];
        /** @var array<string, list<string>> $remarks */
        $remarks = [];
        $rows = SalmonEvent2::find()->orderBy(['id' => SORT_ASC])->all();

        $data = [
            [
                '指定文字列<br>Key String',
                'イカリング<br>SplatNet',
                '名前<br>Name',
                '備考<br>Remarks',
            ],
        ];
        foreach ($rows as $row) {
            // {{{
            $colRemarks = $remarks[$row->key] ?? [];
            if (isset($compats[$row->key])) {
                $colRemarks[] = sprintf(
                    '互換性のため %s も受け付けます',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$row->key],
                    )),
                );
                $colRemarks[] = sprintf(
                    'Also accepts %s for compatibility',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$row->key],
                    )),
                );
            }
            $data[] = [
                sprintf('`%s`', $row->key),
                sprintf('`%s`', $row->splatnet),
                implode('<br>', [
                    Yii::t('app-salmon-event2', $row->name, [], 'ja-JP'),
                    $row->name,
                ]),
                implode('<br>', $colRemarks),
            ];
            // }}}
        }
        echo self::createTable($data);
        return 0;
        // }}}
    }

    public function actionSalmonWeapon(): int
    {
        // {{{
        /** @var array<string, string|list<string>> $compats */
        $compats = [];
        $data = [
            [
                '指定文字列<br>Key String',
                'イカリング<br>SplatNet',
                'ブキ<br>Weapon Name',
                '備考<br>Remarks',
            ],
        ];
        $weapons = SalmonMainWeapon2::find()
            ->orderBy([
                "SUBSTRING(key from 1 for 5) = 'kuma_'" => SORT_DESC, // kuma-san first
                'FLOOR(splatnet / 1000)' => SORT_ASC, // category
                'name' => SORT_ASC,
            ])
            ->all();
        foreach ($weapons as $weapon) {
            $remarks = [];
            if (isset($compats[$weapon->key])) {
                $remarks[] = sprintf(
                    '互換性のため %s も受け付けます',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$weapon->key],
                    )),
                );
                $remarks[] = sprintf(
                    'Also accepts %s for compatibility',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$weapon->key],
                    )),
                );
            }
            $data[] = [
                sprintf('`%s`', $weapon->key),
                $weapon->splatnet !== null ? sprintf('`%d`', $weapon->splatnet) : '',
                implode('<br>', [
                    Yii::t('app-salmon2', '{weapon}', [
                        'weapon' => Yii::t('app-weapon2', $weapon->name, [], 'ja-JP'),
                    ], 'ja-JP'),
                    Yii::t('app-salmon2', '{weapon}', [
                        'weapon' => $weapon->name,
                    ], 'en-US'),
                ]),
                implode('<br>', $remarks),
            ];
        }
        echo self::createTable($data);
        return 0;
        // }}}
    }

    public function actionSalmonSpecial(): int
    {
        // {{{
        /** @var array<string, string|list<string>> $compats */
        $compats = [];
        $data = [
            [
                '指定文字列<br>Key String',
                'イカリング<br>SplatNet',
                '名前<br>Name',
                '備考<br>Remarks',
            ],
        ];
        $weapons = SalmonSpecial2::find()
            ->orderBy([
                'name' => SORT_ASC,
            ])
            ->all();
        foreach ($weapons as $weapon) {
            $remarks = [];
            if (isset($compats[$weapon->key])) {
                $remarks[] = sprintf(
                    '互換性のため %s も受け付けます',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$weapon->key],
                    )),
                );
                $remarks[] = sprintf(
                    'Also accepts %s for compatibility',
                    implode(', ', array_map(
                        static fn (string $value): string => '`' . $value . '`',
                        (array)$compats[$weapon->key],
                    )),
                );
            }
            $data[] = [
                sprintf('`%s`', $weapon->key),
                $weapon->splatnet !== null ? sprintf('`%d`', $weapon->splatnet) : '',
                implode('<br>', [
                    Yii::t('app-special2', $weapon->name, [], 'ja-JP'),
                    $weapon->name,
                ]),
                implode('<br>', $remarks),
            ];
        }
        echo self::createTable($data);
        return 0;
        // }}}
    }

    public function actionSalmonStage(): int
    {
        // {{{
        $data = [
            [
                '指定文字列<br>Key String',
                '名前<br>Name',
                'イカリングヒント<br>SplatNet Hint',
            ],
        ];
        $stages = SalmonMap2::find()
            ->orderBy([
                'name' => SORT_ASC,
            ])
            ->all();
        foreach ($stages as $stage) {
            $data[] = [
                sprintf('`%s`', $stage->key),
                implode('<br>', [
                    Yii::t('app-salmon-map2', $stage->name, [], 'ja-JP'),
                    $stage->name,
                ]),
                $stage->splatnet_hint ? sprintf('`%s`', $stage->splatnet_hint) : ' ',
            ];
        }
        echo self::createTable($data);
        return 0;
        // }}}
    }

    // Markdown Table {{{

    /**
     * @param array<array<string>> $rows
     * @return array<int, int>
     */
    private static function calcWidths(array $rows): array
    {
        $widths = [];
        foreach ($rows as $row) {
            foreach (array_values($row) as $i => $column) {
                $w = self::calcStringWidth($column);
                $widths[$i] = max($widths[$i] ?? 0, $w);
            }
        }
        return $widths;
    }

    private static function calcStringWidth(string $text, int $minWidth = 1): int
    {
        // {{{
        $lines = preg_split('/\x0d\x0a|\x0d|\x0a/s', $text) ?: throw new RuntimeException(preg_last_error_msg());
        return array_reduce(
            array_map(
                static fn (string $line): int => self::strwidth($line),
                $lines,
            ),
            static fn (int $a, int $b): int => max($a, $b),
            $minWidth,
        );
        // }}}
    }

    /**
     * @param array<array<string>> $rows
     */
    private static function createTable(array $rows): string
    {
        // {{{
        $widths = self::calcWidths($rows);

        $result = '';
        foreach (array_values($rows) as $i => $row) {
            $result .= self::createTableRow($row, $widths) . "\n";
            if ($i === 0) {
                $result .= sprintf("|%s|\n", implode('|', array_map(
                    static fn (int $cellWidth): string => str_repeat('-', $cellWidth),
                    $widths,
                )));
            }
        }
        return $result;
        // }}}
    }

    /**
     * @param array<string> $row
     * @param array<int, int> $widths
     */
    private static function createTableRow(array $row, array $widths): string
    {
        $outColumns = [];
        foreach (array_values($row) as $i => $colText) {
            $outColumns[] = $colText . str_repeat(' ', $widths[$i] - self::strwidth($colText));
        }
        return '|' . implode('|', $outColumns) . '|';
    }

    private static function strwidth(string $text): int
    {
        // mb_strwidth may returns wrong value for East Asian Ambiguous Width
        $width = 0;
        $current = 0;
        $next = 0;
        $size = StringHelper::byteLength($text);
        while ($next < $size) {
            $c = grapheme_extract($text, 1, GRAPHEME_EXTR_MAXCHARS, $current, $next);
            if ($c === false) {
                break;
            }

            $v = IntlChar::getIntPropertyValue($c, IntlChar::PROPERTY_EAST_ASIAN_WIDTH);
            if (
                $v === IntlChar::EA_FULLWIDTH ||
                $v === IntlChar::EA_WIDE ||
                $v === IntlChar::EA_AMBIGUOUS
            ) {
                $width += 2;
            } else {
                $width += 1;
            }
            $current = TypeHelper::int($next);
        }
        return $width;
    }

    // }}}
}
