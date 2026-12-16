<?php

declare(strict_types=1);

namespace tests\widgets\v3;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Override;
use Yii;
use app\components\widgets\v3\Result;
use app\models\Result3;
use app\models\Rule3;

/**
 * Tests the result label of Splatoon 3 battles, with "Knockout" or "Time is up"
 */
final class ResultTest extends Unit
{
    /**
     * @var array<string, mixed>|false
     */
    private array|false $savedBundles = false;

    #[Override]
    protected function _before(): void
    {
        // The labels register Bootstrap, which the tests do not publish
        $this->savedBundles = Yii::$app->assetManager->bundles;
        Yii::$app->assetManager->bundles = false;
    }

    #[Override]
    protected function _after(): void
    {
        Yii::$app->assetManager->bundles = $this->savedBundles;
    }

    /**
     * @return array<string, array{string, ?bool, ?string, list<string>, list<string>}>
     */
    public static function resultProvider(): array
    {
        return [
            'knockout' => ['win', true, 'area', ['Victory', 'Knockout'], ['Time is up']],
            'time is up' => ['lose', false, 'area', ['Defeat', 'Time is up'], ['Knockout']],
            'unknown' => ['win', null, 'area', ['Victory'], ['Knockout', 'Time is up']],
            'turf war' => ['win', true, 'nawabari', ['Victory'], ['Knockout', 'Time is up']],
            'no rule' => ['win', true, null, ['Victory', 'Knockout'], ['Time is up']],
            'draw' => ['draw', true, 'area', ['Draw'], ['Knockout', 'Time is up']],
        ];
    }

    /**
     * @param list<string> $contains
     * @param list<string> $notContains
     */
    #[DataProvider('resultProvider')]
    public function testRender(
        string $resultKey,
        ?bool $isKnockout,
        ?string $ruleKey,
        array $contains,
        array $notContains,
    ): void {
        $html = (string)Result::widget([
            'result' => new Result3([
                'key' => $resultKey,
                'name' => match ($resultKey) {
                    'win' => 'Victory',
                    'lose' => 'Defeat',
                    default => 'Draw',
                },
                'label_color' => 'default',
            ]),
            'isKnockout' => $isKnockout,
            'rule' => $ruleKey === null ? null : new Rule3(['key' => $ruleKey]),
        ]);

        foreach ($contains as $text) {
            $this->assertStringContainsString($text, $html);
        }
        foreach ($notContains as $text) {
            $this->assertStringNotContainsString($text, $html);
        }
    }

    public function testNoResult(): void
    {
        $this->assertSame('', (string)Result::widget(['isKnockout' => true]));
    }
}
