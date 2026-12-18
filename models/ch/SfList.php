<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\ch;

use Override;
use Stringable;
use Yii;
use yii\base\Model;

use function array_map;
use function implode;
use function preg_match;
use function strlen;
use function usort;

final class SfList extends Model implements Stringable
{
    /**
     * @var list<SfItem>
     */
    public array $items = [];

    public static function create(string $text, bool $sort = true): ?self
    {
        $obj = Yii::createObject(['class' => static::class]);
        if (!$obj->parse($text, $sort)) {
            return null;
        }
        return $obj;
    }

    #[Override]
    public function __toString(): string
    {
        return implode(',', array_map(
            static fn (SfItem $item): string => (string)$item,
            $this->items,
        ));
    }

    protected function parse(string $encoded, bool $sort): bool
    {
        $this->items = [];
        $items = [];

        while (strlen($encoded) > 0) {
            if ((($_ = SfItem::parseAndCreate($encoded)) ?? []) === []) {
                return false;
            }

            if ($_[0] === null) {
                return false;
            }
            $items[] = $_[0];

            if ($_[1] === '') { // done!
                break;
            }

            if (preg_match('/\A[\x20\x09]*,[\x20\x09]*(.*)\z/', $_[1], $match) !== 1) {
                return false;
            }
            $encoded = $match[1];
        }

        if ($sort) {
            usort($items, SfItem::compare(...));
        }

        $this->items = $items;
        return true;
    }
}
