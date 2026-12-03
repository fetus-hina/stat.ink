<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace StatInk\Sniffs\Functions;

use Override;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

use function array_key_last;
use function in_array;
use function is_array;
use function is_string;

use const T_CLOSURE;
use const T_FN;
use const T_FUNCTION;
use const T_STATIC;
use const T_VARIABLE;
use const T_WHITESPACE;

/**
 * Disallows the static variables in the functions (`static $cache = null;`)
 *
 * PHPStan does not know their types, and in a method they are shared by all the instances. Use a
 * typed property instead.
 */
final class DisallowStaticVariableSniff implements Sniff
{
    /**
     * @return list<int|string>
     */
    #[Override]
    public function register(): array
    {
        return [T_STATIC];
    }

    #[Override]
    public function process(File $phpcsFile, int $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();

        // "static $var", not "static function", "static fn", "static::" or "new static"
        $next = $phpcsFile->findNext(T_WHITESPACE, $stackPtr + 1, null, true);
        $variable = $next === false ? null : ($tokens[$next] ?? null);
        if (
            !is_array($variable) ||
            ($variable['code'] ?? null) !== T_VARIABLE ||
            !is_string($name = $variable['content'] ?? null)
        ) {
            return;
        }

        // In a function, not a property of a class
        $static = $tokens[$stackPtr] ?? null;
        $conditions = is_array($static) ? ($static['conditions'] ?? null) : null;
        if (!is_array($conditions) || !$conditions) {
            return;
        }
        $innermost = $conditions[array_key_last($conditions)];
        if (!in_array($innermost, [T_FUNCTION, T_CLOSURE, T_FN], true)) {
            return;
        }

        $phpcsFile->addError(
            'Static variable %s in a function; use a typed property instead',
            $stackPtr,
            'Found',
            [$name],
        );
    }
}
