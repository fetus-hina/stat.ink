<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use app\enums\CoseAlgorithm as CoseAlgorithmEnum;
use app\models\CoseAlgorithm;

/**
 * Tests the master of the COSE algorithms against the algorithms this server offers
 */
final class CoseAlgorithmTest extends Unit
{
    public function testTheMasterHoldsEveryAlgorithmOffered(): void
    {
        $names = CoseAlgorithm::find()->select(['name', 'id'])->indexBy('id')->column();
        foreach (CoseAlgorithmEnum::cases() as $alg) {
            $this->assertArrayHasKey($alg->value, $names, $alg->name);
        }

        $this->assertSame('ML-DSA-65', $names[CoseAlgorithmEnum::MLDSA65->value]);
        $this->assertSame('EdDSA', $names[CoseAlgorithmEnum::EdDSA->value]);
        $this->assertSame('RS256', $names[CoseAlgorithmEnum::RS256->value]);
    }
}
