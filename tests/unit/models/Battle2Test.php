<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use app\components\behaviors\ClientUuidBehavior;
use app\models\Battle2;
use yii\base\ModelEvent;

use function array_filter;
use function array_values;

final class Battle2Test extends Unit
{
    public function testTheClientUuidBehaviorTakesTheNamespaceOfTheModel(): void
    {
        $behaviors = array_values(array_filter(
            new Battle2()->getBehaviors(),
            static fn (object $behavior): bool => $behavior instanceof ClientUuidBehavior,
        ));

        $this->assertCount(1, $behaviors);
        $this->assertInstanceOf(ClientUuidBehavior::class, $behaviors[0]);
        $this->assertSame(Battle2::CLIENT_UUID_NAMESPACE, $behaviors[0]->namespace);
    }

    public function testCreateClientUuid(): void
    {
        $this->assertSame(
            ClientUuidBehavior::createUuid('client-id', Battle2::CLIENT_UUID_NAMESPACE),
            Battle2::createClientUuid('client-id'),
        );
    }

    public function testAnUpdatedBattleIsNotUsedForTheStatistics(): void
    {
        $battle = new Battle2(['is_automated' => true, 'use_for_entire' => true]);
        $battle->setOldAttributes(['id' => 1, 'is_automated' => false, 'use_for_entire' => false]);
        $battle->trigger(Battle2::EVENT_BEFORE_UPDATE, new ModelEvent());

        $this->assertFalse($battle->is_automated);
        $this->assertFalse($battle->use_for_entire);
    }
}
