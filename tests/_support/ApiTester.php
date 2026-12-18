<?php

declare(strict_types=1);

use Codeception\Actor;
use Codeception\Lib\Friend;
use _generated\ApiTesterActions;
use app\components\helpers\Password;
use app\models\User;
use yii\db\Expression;

/**
 * Inherited Methods
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method Friend haveFriend($name, $actorClass = null)
 *
 * @SuppressWarnings(PHPMD)
*/
class ApiTester extends Actor
{
    use ApiTesterActions;

    /**
     * Creates a user, who has an API key. The transaction of the test removes it.
     */
    public function haveUser(string $screenName = 'test_user'): User
    {
        $user = Yii::createObject([
            'class' => User::class,
            'name' => $screenName,
            'screen_name' => $screenName,
            'join_at' => new Expression('NOW()'),
            // The database requires a password or a passkey
            'password' => Password::dummyHash(),
        ]);
        if (!$user->save()) {
            throw new RuntimeException('Could not create the user: ' . json_encode($user->getFirstErrors()));
        }

        return $user;
    }

    /**
     * Sends the API key of the user as the bearer token of the next requests
     */
    public function amAuthenticatedAs(User $user): void
    {
        $this->amBearerAuthenticated($user->api_key);
    }
}
