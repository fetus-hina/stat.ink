<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\AcceptLanguage;
use app\models\query\AcceptLanguageQuery;
use yii\helpers\StringHelper;

use function array_find;
use function chr;
use function preg_match;
use function str_replace;
use function strcmp;
use function strlen;
use function strtolower;

/**
 * Implements what gii does not generate for AcceptLanguage
 */
#[InjectTo([AcceptLanguage::class])]
trait AcceptLanguageTrait
{
    #[Override]
    public static function find(): AcceptLanguageQuery
    {
        return new AcceptLanguageQuery(static::class);
    }

    public static function findMatched(string $test): ?self
    {
        return array_find(
            static::find()->all(),
            static fn (self $self): bool => $self->isMatch($test),
        );
    }

    public static function compare(self $a, self $b): int
    {
        $ruleA = $a->rule;
        $ruleB = $b->rule;

        if ($ruleA === '*' || $ruleB === '*') {
            return $ruleA === '*' ? 1 : -1;
        }

        return strlen($ruleB) - strlen($ruleA)
            ?: strcmp(str_replace('*', chr(0), $ruleA), str_replace('*', chr(0), $ruleB));
    }

    public function isMatch(string $test): bool
    {
        $test = strtolower($test);

        if (preg_match('/^([a-z]+)\*$/', $this->rule, $match) === 1) { // "ja*" form
            // test it as "ja or ja-*"
            return ($test === $match[1]) || StringHelper::matchWildcard($match[1] . '-*', $test);
        }

        return StringHelper::matchWildcard($this->rule, $test);
    }
}
