<?php

/**
 * @copyright Copyright (C) 2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use function implode;

/**
 * The content of robots.txt
 */
final class RobotsTxt
{
    public static function content(bool $isProduction): string
    {
        // Keep the crawlers away from the sites under development
        if (!$isProduction) {
            return implode("\n", [
                'User-agent: *',
                'Disallow: /',
            ]);
        }

        $disallow = [
            'Disallow: /api/internal/',
            'Disallow: /login',
            'Disallow: /logout',
            'Disallow: /register',
            'Disallow: /user/',
            'Disallow: /*?filter',
            'Disallow: /*?f%5B',
        ];
        return implode("\n", [
            'User-agent: *',
            ...$disallow,
            '',
            'User-agent: Googlebot',
            'User-agent: Bingbot',
            'User-agent: DuckDuckBot',
            'User-agent: YandexBot',
            'User-agent: Slurp',
            'User-agent: Applebot',
            ...$disallow,
            'Crawl-delay: 20',
            '',
            'User-agent: GPTBot',
            'User-agent: ChatGPT-User',
            'User-agent: OAI-SearchBot',
            'User-agent: ClaudeBot',
            'User-agent: Claude-User',
            'User-agent: Claude-SearchBot',
            'User-agent: anthropic-ai',
            'User-agent: Google-Extended',
            'User-agent: Applebot-Extended',
            'User-agent: Meta-ExternalAgent',
            'User-agent: Meta-ExternalFetcher',
            'User-agent: PerplexityBot',
            'User-agent: Perplexity-User',
            'User-agent: Bytespider',
            'User-agent: CCBot',
            'User-agent: Amazonbot',
            'User-agent: cohere-ai',
            'User-agent: DuckAssistBot',
            ...$disallow,
            'Crawl-delay: 60',
            '',
            'User-agent: AhrefsBot',
            'User-agent: SemrushBot',
            'User-agent: MJ12bot',
            'User-agent: DotBot',
            'User-agent: PetalBot',
            'Disallow: /',
            '',
            'User-agent: Baiduspider',
            'Disallow: /',
        ]);
    }
}
