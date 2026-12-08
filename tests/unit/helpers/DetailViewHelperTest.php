<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use LogicException;
use app\components\helpers\DetailViewHelper;
use yii\i18n\Formatter;

final class DetailViewHelperTest extends Unit
{
    public function testFormatValue(): void
    {
        $formatter = new Formatter();

        $this->assertSame(
            '&lt;b&gt;',
            DetailViewHelper::formatValue(['value' => '<b>', 'format' => 'text'], $formatter),
        );
        $this->assertSame(
            '<b>',
            DetailViewHelper::formatValue(['value' => '<b>', 'format' => 'raw'], $formatter),
        );
        $this->assertSame(
            'formatted: 42',
            DetailViewHelper::formatValue(
                [
                    'value' => 42,
                    'format' => static fn (mixed $value): string => 'formatted: ' . (string)$value,
                ],
                $formatter,
            ),
        );
    }

    public function testFormatValueWithInvalidFormat(): void
    {
        $this->expectException(LogicException::class);
        DetailViewHelper::formatValue(['value' => 42, 'format' => 1], new Formatter());
    }

    public function testRenderTemplate(): void
    {
        $this->assertSame(
            '<tr><th class="caption">Label</th><td data-x="1">Value</td></tr>',
            DetailViewHelper::renderTemplate(
                [
                    'label' => 'Label',
                    'captionOptions' => ['class' => 'caption'],
                    'contentOptions' => ['data-x' => '1'],
                ],
                'Value',
            ),
        );
    }

    public function testRenderTemplateWithoutOptions(): void
    {
        // The options are missing or null when the attribute does not set them
        $this->assertSame(
            '<tr><th>Label</th><td>Value</td></tr>',
            DetailViewHelper::renderTemplate(['label' => 'Label', 'contentOptions' => null], 'Value'),
        );
    }

    public function testRenderTemplateWithCustomTemplate(): void
    {
        $this->assertSame(
            '<div title="Label">Label: Value</div>',
            DetailViewHelper::renderTemplate(
                ['label' => 'Label'],
                'Value',
                '<div title="{label}">{label}: {value}</div>',
            ),
        );
    }
}
