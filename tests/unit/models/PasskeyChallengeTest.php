<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use Yii;
use app\enums\PasskeyPurpose;
use app\models\PasskeyChallenge;
use yii\db\Expression;

use function bin2hex;
use function random_bytes;

/**
 * Uses the database; the Yii2 module rolls back each test
 */
final class PasskeyChallengeTest extends Unit
{
    public function testTakeReturnsTheIssuedChallengeOnce(): void
    {
        $issued = PasskeyChallenge::create(
            PasskeyPurpose::Signup,
            "\x00\x01binary\xff",
            null,
            ['screen_name' => 'foo', 'name' => 'Foo'],
        );

        $taken = PasskeyChallenge::take($issued->token, PasskeyPurpose::Signup, null);
        $this->assertNotNull($taken);
        $this->assertSame('AAFiaW5hcnn_', $taken->challenge);
        // JSONB does not keep the key order
        $this->assertEquals(['screen_name' => 'foo', 'name' => 'Foo'], $taken->payload);

        $this->assertNull(PasskeyChallenge::take($issued->token, PasskeyPurpose::Signup, null));
    }

    public function testPayloadIsOptional(): void
    {
        $issued = PasskeyChallenge::create(PasskeyPurpose::Login, 'challenge', null);

        $taken = PasskeyChallenge::take($issued->token, PasskeyPurpose::Login, null);
        $this->assertNotNull($taken);
        $this->assertNull($taken->payload);
    }

    public function testCannotTakeWithAnotherPurpose(): void
    {
        $issued = PasskeyChallenge::create(PasskeyPurpose::Login, 'challenge', null);

        $this->assertNull(PasskeyChallenge::take($issued->token, PasskeyPurpose::Signup, null));
    }

    public function testBoundToTheUser(): void
    {
        $userId = $this->createUser();
        $issued = PasskeyChallenge::create(PasskeyPurpose::Reauth, 'challenge', $userId);

        $this->assertNull(PasskeyChallenge::take($issued->token, PasskeyPurpose::Reauth, null));
        $this->assertNull(PasskeyChallenge::take($issued->token, PasskeyPurpose::Reauth, $userId + 1));
        $this->assertNotNull(PasskeyChallenge::take($issued->token, PasskeyPurpose::Reauth, $userId));
    }

    public function testUnboundChallengeCannotBeTakenAsAUser(): void
    {
        $issued = PasskeyChallenge::create(PasskeyPurpose::Login, 'challenge', null);

        $this->assertNull(PasskeyChallenge::take($issued->token, PasskeyPurpose::Login, 1));
    }

    public function testCannotTakeAnExpiredChallenge(): void
    {
        $issued = PasskeyChallenge::create(PasskeyPurpose::Login, 'challenge', null);
        $this->expire($issued);

        $this->assertNull(PasskeyChallenge::take($issued->token, PasskeyPurpose::Login, null));
    }

    public function testDeleteExpiredKeepsValidChallenges(): void
    {
        $expired = PasskeyChallenge::create(PasskeyPurpose::Login, 'challenge', null);
        $this->expire($expired);
        $valid = PasskeyChallenge::create(PasskeyPurpose::Login, 'challenge', null);

        PasskeyChallenge::deleteExpired();

        $this->assertFalse(PasskeyChallenge::find()->andWhere(['token' => $expired->token])->exists());
        $this->assertTrue(PasskeyChallenge::find()->andWhere(['token' => $valid->token])->exists());
    }

    public function testTokensAreUnique(): void
    {
        $a = PasskeyChallenge::create(PasskeyPurpose::Login, 'challenge', null);
        $b = PasskeyChallenge::create(PasskeyPurpose::Login, 'challenge', null);

        $this->assertNotSame($a->token, $b->token);
    }

    private function expire(PasskeyChallenge $model): void
    {
        PasskeyChallenge::updateAll(
            ['expires_at' => new Expression("NOW() - INTERVAL '1 second'")],
            ['token' => $model->token],
        );
    }

    private function createUser(): int
    {
        $suffix = bin2hex(random_bytes(4));
        $db = Yii::$app->db;
        $db->createCommand()
            ->insert('{{%user}}', [
                'name' => 'Test',
                'screen_name' => 'test_' . $suffix,
                'password' => 'dummy',
                'api_key' => 'test-' . bin2hex(random_bytes(16)),
                'join_at' => new Expression('NOW()'),
            ])
            ->execute();
        return (int)$db->getLastInsertID('user_id_seq');
    }
}
