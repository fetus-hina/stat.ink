<?php //phpcs:disable PSR1.Files.SideEffects.FoundWithSymbols

declare(strict_types=1);

define('YII_ENV', 'test');
defined('YII_DEBUG') || define('YII_DEBUG', true);

// The Yii2 module of Codeception creates the application for each test, and the error handler of each one registers
// itself with register_shutdown_function(), which keeps it and its reserved memory until the end of the process.
// Codeception handles the errors of the tests instead.
define('YII_ENABLE_ERROR_HANDLER', false);

require_once __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';
require_once __DIR__ . '/../vendor/autoload.php';

// phpstan.neon includes phar://phpstan.phar/conf/bleedingEdge.neon. The phpstan command registers
// the alias "phpstan.phar" of its phar, but loading PHPStan through Composer (the tests that run
// PHPStan with phpstan.neon) does not, so register it here.
$phpstanPhar = __DIR__ . '/../vendor/phpstan/phpstan/phpstan.phar';
if (is_file($phpstanPhar)) {
    Phar::loadPhar($phpstanPhar, 'phpstan.phar');
}
unset($phpstanPhar);
