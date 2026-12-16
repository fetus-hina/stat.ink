<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Yii;
use app\models\Language;
use app\models\SlackAddForm;

use function array_merge;

final class SlackAddFormTest extends Unit
{
    #[DataProvider('webhookUrlData')]
    public function testWebhookUrl(bool $expect, string $url): void
    {
        $model = Yii::createObject(array_merge(
            ['class' => SlackAddForm::class],
            $this->getValidAttributes(),
            ['webhook_url' => $url],
        ));
        $model->validate();
        $this->assertEquals($expect, !$model->hasErrors('webhook_url'));
    }

    /**
     * @return array<string, array{bool, string}>
     */
    public static function webhookUrlData(): array
    {
        return [
            'example.com' => [
                false,
                'https://example.com/',
            ],
            'slack.com' => [
                true,
                'https://hooks.slack.com/services/Txxxxxxxxxxxxxxxxxx/xxxxxxxxxxxxxxxxxxxxxxxx',
            ],
            'discordapp.com' => [
                true,
                'https://discordapp.com/api/webhooks/1234/00aaAA/slack',
            ],
            'discord.com' => [
                true,
                'https://discord.com/api/webhooks/1234/00aaAA/slack',
            ],
        ];
    }

    /**
     * @return array{webhook_url: string, username: string, icon: string, channel: string, language_id: int}
     */
    private function getValidAttributes(): array
    {
        return [
            'webhook_url' => 'https://hooks.slack.com/services/Txxxxxxxxxxxxxxxxxx/xxxxxxxxxxxxxxxxxxxxxxxx',
            'username' => 'UserName',
            'icon' => ':oden:',
            'channel' => '#general',
            'language_id' => Language::findOne(['lang' => 'ja-JP'])->id,
        ];
    }
}
