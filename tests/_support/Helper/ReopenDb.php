<?php

declare(strict_types=1);

namespace Helper;

use Codeception\Module;
use Codeception\TestInterface;
use Override;
use Yii;

/**
 * Closes the database connection that the web application opened while it started.
 *
 * The Yii2 module starts the transaction, which it rolls back after each test, only for the
 * connections that open after the application starts. The web application opens the connection
 * while it starts (it reads the languages and the time zones), so the writes of the test would be
 * committed. Closing the connection lets the next query open it again inside the transaction.
 * Enable this module after the Yii2 module, so that this runs after the Yii2 module started the
 * application.
 */
final class ReopenDb extends Module
{
    #[Override]
    public function _before(TestInterface $test): void
    {
        Yii::$app?->db->close();
    }
}
