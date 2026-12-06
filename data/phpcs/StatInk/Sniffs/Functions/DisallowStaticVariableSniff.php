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
use PHP_CodeSniffer\Util\Tokens;

use function array_reverse;
use function in_array;
use function is_array;
use function is_string;

use const T_ANON_CLASS;
use const T_CLASS;
use const T_CLOSURE;
use const T_ENUM;
use const T_FN;
use const T_FUNCTION;
use const T_INTERFACE;
use const T_STATIC;
use const T_TRAIT;
use const T_VARIABLE;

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
        $next = $phpcsFile->findNext(Tokens::EMPTY_TOKENS, $stackPtr + 1, null, true);
        $variable = $next === false ? null : ($tokens[$next] ?? null);
        if (
            !is_array($variable) ||
            ($variable['code'] ?? null) !== T_VARIABLE ||
            !is_string($name = $variable['content'] ?? null)
        ) {
            return;
        }

        // In a function (even in a block in it), not a property of a class
        $static = $tokens[$stackPtr] ?? null;
        $conditions = is_array($static) ? ($static['conditions'] ?? null) : null;
        if (!is_array($conditions)) {
            return;
        }
        $inFunction = false;
        foreach (array_reverse($conditions) as $code) {
            if (in_array($code, [T_FUNCTION, T_CLOSURE, T_FN], true)) {
                $inFunction = true;
                break;
            }
            if (in_array($code, [T_CLASS, T_ANON_CLASS, T_TRAIT, T_ENUM, T_INTERFACE], true)) {
                break;
            }
        }
        if (!$inFunction) {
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
