<?php

declare(strict_types=1);

namespace tests\widgets;

use Codeception\Test\Unit;
use Override;
use Yii;
use app\components\widgets\PlayerName2Widget;
use app\enums\BlackoutMode;
use app\models\ForceBlackout2;
use app\models\SalmonPlayer2;
use app\models\User;
use yii\web\User as WebUser;
use yii\web\View;

use function str_contains;

/**
 * Tests the name of a player of Salmon Run (Splatoon 2) that PlayerName2Widget renders: shown or anonymized by
 * Blackout::isNameHidden() (tested by BlackoutTest) with the values of the player, the owner and the viewer
 */
final class PlayerName2WidgetTest extends Unit
{
    private const string NAME = 'Player<1>';
    private const int OWNER_ID = 1;

    /**
     * @var array<string, mixed>|false
     */
    private array|false $savedBundles = false;
    private mixed $savedUser = null;

    #[Override]
    protected function _before(): void
    {
        // The anonymized name registers its script, which the tests do not publish
        $this->savedBundles = Yii::$app->assetManager->bundles;
        Yii::$app->assetManager->bundles = false;

        // The console application has no user component
        $this->savedUser = Yii::$app->getComponents()['user'] ?? null;
        Yii::$app->set('user', [
            'class' => WebUser::class,
            'identityClass' => User::class,
            'enableSession' => false,
        ]);
    }

    #[Override]
    protected function _after(): void
    {
        Yii::$app->assetManager->bundles = $this->savedBundles;
        Yii::$app->set('user', $this->savedUser);
    }

    public function testPassesSettingOfOwner(): void
    {
        $this->assertFalse(self::isAnonymized($this->render(self::player(), self::owner(BlackoutMode::No))));
        $this->assertTrue(self::isAnonymized($this->render(self::player(), self::owner(BlackoutMode::Always))));
    }

    public function testPassesLobbyAndTeam(): void
    {
        $owner = self::owner(BlackoutMode::NotFriend);

        $this->assertTrue(self::isAnonymized($this->render(self::player(), $owner)));
        $this->assertFalse(self::isAnonymized($this->render(self::player(), $owner, isPrivate: true)));
        $this->assertFalse(self::isAnonymized($this->render(self::player(), $owner, isMyTeam: true)));
    }

    public function testWithoutOwnerAnonymizes(): void
    {
        $this->assertTrue(self::isAnonymized($this->render(self::player(), null)));
    }

    public function testShowsAllToLoggedInOwner(): void
    {
        $owner = self::owner(BlackoutMode::Always);
        $this->webUser()->setIdentity($owner);

        $this->assertFalse(self::isAnonymized($this->render(self::player(), $owner)));
    }

    public function testAlwaysShowsUploader(): void
    {
        $player = self::player();
        $player->is_me = true;

        $this->assertFalse(self::isAnonymized($this->render($player, self::owner(BlackoutMode::Always))));
    }

    public function testForceBlackoutWinsOverSetting(): void
    {
        $player = self::player();
        $player->splatnet_id = 'abcdef0123456789';
        $player->populateRelation('forceBlackout', new ForceBlackout2());

        $this->assertTrue(self::isAnonymized($this->render($player, self::owner(BlackoutMode::No))));
    }

    public function testShownNameIsEncoded(): void
    {
        $html = $this->render(self::player(), self::owner(BlackoutMode::No));

        $this->assertStringContainsString('Player&lt;1&gt;', $html);
        $this->assertStringNotContainsString(self::NAME, $html);
    }

    public function testAnonymizedNameIsHidden(): void
    {
        $html = $this->render(self::player(), self::owner(BlackoutMode::Always));

        $this->assertStringNotContainsString('Player', $html);
    }

    private function render(
        SalmonPlayer2 $player,
        ?User $owner,
        bool $isPrivate = false,
        bool $isMyTeam = false,
    ): string {
        return (string)PlayerName2Widget::widget([
            'view' => new View(),
            'player' => $player,
            'user' => $owner,
            'nameOnly' => true,
            'isPrivate' => $isPrivate,
            'isMyTeam' => $isMyTeam,
        ]);
    }

    private function webUser(): WebUser
    {
        $user = Yii::$app->get('user');
        $this->assertInstanceOf(WebUser::class, $user);
        return $user;
    }

    private static function isAnonymized(string $html): bool
    {
        return str_contains($html, 'anonymize');
    }

    private static function player(): SalmonPlayer2
    {
        $player = new SalmonPlayer2();
        $player->id = 1;
        $player->work_id = 1;
        $player->is_me = false;
        $player->name = self::NAME;
        $player->populateRelation('forceBlackout', null);
        return $player;
    }

    private static function owner(BlackoutMode $mode): User
    {
        $user = new User();
        $user->id = self::OWNER_ID;
        $user->blackout_list = $mode->value;
        return $user;
    }
}
