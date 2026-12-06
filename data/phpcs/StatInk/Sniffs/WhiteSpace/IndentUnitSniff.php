<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace StatInk\Sniffs\WhiteSpace;

use Override;
use PHP_CodeSniffer\Exceptions\RuntimeException;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

use function is_array;
use function is_int;
use function is_string;
use function ltrim;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function strlen;
use function substr;

use const T_COMMENT;
use const T_DOC_COMMENT_OPEN_TAG;
use const T_INLINE_HTML;
use const T_OPEN_TAG;
use const T_WHITESPACE;

/**
 * Checks that every line is indented with spaces by a multiple of the unit
 *
 * Unlike the indentation sniffs of PHP_CodeSniffer, this checks only the spaces at the start of the
 * lines, whether they are PHP or inline HTML, so it works for the templates, where the spaces before
 * "<?php" and "<?=" are inline HTML. The lines inside strings, heredocs and the doc comments (and the
 * other multi-line comments) are not checked, since their spaces are content or follow the comment
 * style.
 */
final class IndentUnitSniff implements Sniff
{
    public int $unit = 2;

    /**
     * @return list<int|string>
     */
    #[Override]
    public function register(): array
    {
        return [T_OPEN_TAG, T_INLINE_HTML];
    }

    #[Override]
    public function process(File $phpcsFile, int $stackPtr): int
    {
        if ($this->unit < 1) {
            throw new RuntimeException(sprintf('The unit of %s must be 1 or more', self::class));
        }

        $lastLine = 0;
        for ($i = 0; $i < $phpcsFile->numTokens; $i++) {
            $token = self::token($phpcsFile, $i);
            if ($token === null || $token['line'] === $lastLine || $token['column'] !== 1) {
                continue;
            }

            $lastLine = $token['line'];
            $this->checkLine($phpcsFile, $i, $token);
        }

        return $phpcsFile->numTokens;
    }

    /**
     * @param array{code: int|string, content: string, line: int, column: int} $token
     */
    private function checkLine(File $phpcsFile, int $first, array $token): void
    {
        $content = $token['content'];
        $next = self::token($phpcsFile, $first + 1);
        $nextOnLine = $next !== null && $next['line'] === $token['line'] ? $next : null;

        if ($token['code'] === T_INLINE_HTML) {
            $indent = substr($content, 0, strlen($content) - strlen(ltrim($content, " \t")));
            if (ltrim($content, " \t\r\n") === '' && $nextOnLine === null) {
                // A blank line; the spaces before "<?php" on the same line are checked
                return;
            }
        } elseif ($token['code'] === T_WHITESPACE) {
            if ($nextOnLine === null) {
                return; // a blank line
            }

            $indent = $content;
            $code = $nextOnLine['code'];
            // The lines inside a doc comment or another multi-line comment, but not the first one
            if (
                (
                    is_string($code) &&
                    str_starts_with($code, 'PHPCS_T_DOC_COMMENT') &&
                    $code !== T_DOC_COMMENT_OPEN_TAG
                ) ||
                ($code === T_COMMENT && !self::startsComment($nextOnLine['content']))
            ) {
                return;
            }
        } else {
            // A string, a heredoc or a comment that continues from the line above, or code at the
            // column 1
            return;
        }

        if (str_contains($indent, "\t")) {
            $phpcsFile->addError('Indent with spaces, not tabs', $first, 'Tab');
            return;
        }

        $width = strlen($indent);
        if ($width % $this->unit !== 0) {
            $phpcsFile->addError(
                'The indentation must be a multiple of %s spaces; found %s',
                $first,
                'NotMultiple',
                [$this->unit, $width],
            );
        }
    }

    /**
     * Returns the token, with its content before phpcs replaces the tabs with spaces (tab-width)
     *
     * @return array{code: int|string, content: string, line: int, column: int}|null
     */
    private static function token(File $phpcsFile, int $ptr): ?array
    {
        $token = $phpcsFile->getTokens()[$ptr] ?? null;
        if (!is_array($token)) {
            return null;
        }

        $code = $token['code'] ?? null;
        $content = $token['orig_content'] ?? $token['content'] ?? null;
        $line = $token['line'] ?? null;
        $column = $token['column'] ?? null;
        if (
            !(is_int($code) || is_string($code)) ||
            !is_string($content) ||
            !is_int($line) ||
            !is_int($column)
        ) {
            throw new RuntimeException(sprintf('Unexpected token at %d', $ptr));
        }

        return [
            'code' => $code,
            'content' => $content,
            'line' => $line,
            'column' => $column,
        ];
    }

    private static function startsComment(string $content): bool
    {
        $content = ltrim($content);
        return str_starts_with($content, '//') ||
            str_starts_with($content, '#') ||
            str_starts_with($content, '/*');
    }
}
