<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use app\models\Battle3;
use app\models\Salmon3;
use yii\helpers\Html;

use function array_map;
use function array_slice;
use function implode;
use function usort;

/**
 * Builds the content of the entries of the battle and job feeds
 *
 * An entry lists its data as items of a label and a value, and the items without a value are left
 * out.
 */
final class FeedEntryContent
{
    /**
     * Renders the items as a definition list, or returns '' when no item has a value
     *
     * @param list<array{string, string|null}> $items
     */
    public static function definitionList(array $items): string
    {
        $html = implode('', array_map(
            static fn (array $item): string => Html::tag('dt', Html::encode($item[0])) .
                Html::tag('dd', Html::encode($item[1])),
            self::filled($items),
        ));

        return $html === '' ? '' : Html::tag('dl', $html);
    }

    /**
     * Returns the items as a line of text such as "Result: Victory | Kills / Deaths: 7 / 5", escaped
     * as HTML for the description of RSS and the summary of Atom (type="html")
     *
     * @param list<array{string, string|null}> $items
     */
    public static function summary(array $items): string
    {
        // The labels and the values may contain a slash, as in "Kills / Deaths"
        return Html::encode(implode(' | ', array_map(
            static fn (array $item): string => "{$item[0]}: {$item[1]}",
            self::filled($items),
        )));
    }

    /**
     * Returns the title of an entry for the feed type, escaped as HTML for Atom (type="html")
     *
     * The title of RSS is plain text, which laminas-feed escapes as XML.
     */
    public static function title(string $title, string $feedType): string
    {
        return $feedType === 'atom' ? Html::encode($title) : $title;
    }

    /**
     * Returns the latest models by the time when they were played, newest first
     *
     * The time is the one of CombinedBattles::getPlayedAt(), and the models played at the same time
     * are in the descending order of the ID.
     *
     * @template T of Battle3|Salmon3
     * @param array<T> $models
     * @return list<T>
     */
    public static function latestByPlayedAt(array $models, int $limit): array
    {
        usort(
            $models,
            static fn (Battle3|Salmon3 $a, Battle3|Salmon3 $b): int => [
                CombinedBattles::getPlayedAt($b),
                $b->id,
            ] <=> [
                CombinedBattles::getPlayedAt($a),
                $a->id,
            ],
        );

        return array_slice($models, 0, $limit);
    }

    /**
     * @param list<array{string, string|null}> $items
     * @return list<array{string, string}>
     */
    private static function filled(array $items): array
    {
        $filled = [];
        foreach ($items as [$label, $value]) {
            if ($value !== null) {
                $filled[] = [$label, $value];
            }
        }

        return $filled;
    }
}
