<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan;

use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use app\components\phpstan\YiiParamsAccessRule;
use app\tests\unit\phpstan\data\YiiParamsAccess\AllowedReader;

/**
 * @extends RuleTestCase<YiiParamsAccessRule>
 */
final class YiiParamsAccessRuleTest extends RuleTestCase
{
    public function testRule(): void
    {
        $message = 'Read the application params through app\components\helpers\AppParams, not ->params of the application.';
        $this->analyse([__DIR__ . '/data/yii-params-access.php'], [
            [$message, 18],
            [$message, 19],
            [$message, 20],
            [$message, 21],
            [$message, 29],
        ]);
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new YiiParamsAccessRule(AllowedReader::class);
    }

    /**
     * The whole config, since mspirkov/yii2-phpstan types Yii::$app
     *
     * @return string[]
     */
    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/../../../phpstan.neon',
        ];
    }
}
