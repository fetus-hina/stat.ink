<?php

declare(strict_types=1);

namespace tests\models\openapi;

use Codeception\Test\Unit;
use app\models\User;
use app\models\openapi\UserForSalmon2;

use function class_parents;

/**
 * Tests UserForSalmon2, the schema of the users in the Salmon Run results of the API
 */
final class UserForSalmon2Test extends Unit
{
    public function testRefNameIsTheUser(): void
    {
        // The name is part of the published API document, so it must not change
        $this->assertSame('__5n7x__User', UserForSalmon2::oapiRefName());
        $this->assertSame(['$ref' => '#/components/schemas/__5n7x__User'], UserForSalmon2::oapiRef());
    }

    public function testIsNotAUser(): void
    {
        // It is a schema, not a model; the model of the users can then be final
        $this->assertNotContains(User::class, class_parents(UserForSalmon2::class) ?: []);
    }
}
