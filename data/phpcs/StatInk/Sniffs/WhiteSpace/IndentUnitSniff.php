<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace StatInk\Sniffs\WhiteSpace;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

use function is_string;
use function ltrim;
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
    public function register(): array
    {
        return [T_OPEN_TAG, T_INLINE_HTML];
    }

    public function process(File $phpcsFile, int $stackPtr): int
    {
        $tokens = $phpcsFile->getTokens();
        $lastLine = 0;
        for ($i = 0; $i < $phpcsFile->numTokens; $i++) {
            $token = $tokens[$i];
            if ($token['line'] === $lastLine || $token['column'] !== 1) {
                continue;
            }
            $lastLine = $token['line'];
            $this->checkLine($phpcsFile, $i);
        }

        return $phpcsFile->numTokens;
    }

    private function checkLine(File $phpcsFile, int $first): void
    {
        $tokens = $phpcsFile->getTokens();
        $token = $tokens[$first];
        // phpcs replaces the tabs with spaces when tab-width is set
        $content = $token['orig_content'] ?? $token['content'];

        if ($token['code'] === T_INLINE_HTML) {
            $indent = substr($content, 0, strlen($content) - strlen(ltrim($content, " \t")));
            if (ltrim($content, " \t\r\n") === '') {
                // A blank line, or the spaces before "<?php" on the same line
                $next = $first + 1;
                if (!isset($tokens[$next]) || $tokens[$next]['line'] !== $token['line']) {
                    return;
                }
            }
        } elseif ($token['code'] === T_WHITESPACE) {
            $indent = $content;
            $next = $first + 1;
            if (!isset($tokens[$next]) || $tokens[$next]['line'] !== $token['line']) {
                return; // a blank line
            }
            $code = $tokens[$next]['code'];
            // The lines inside a doc comment or another multi-line comment, but not the first one
            if (
                (
                    is_string($code) &&
                    str_starts_with($code, 'PHPCS_T_DOC_COMMENT') &&
                    $code !== T_DOC_COMMENT_OPEN_TAG
                ) ||
                ($code === T_COMMENT && !$this->startsComment($tokens[$next]['content']))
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

    private function startsComment(string $content): bool
    {
        $content = ltrim($content);
        return str_starts_with($content, '//') ||
            str_starts_with($content, '#') ||
            str_starts_with($content, '/*');
    }
}
