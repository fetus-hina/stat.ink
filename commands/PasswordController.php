<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use Override;
use Random\Randomizer;
use app\components\helpers\Password;
use yii\console\Controller;

use function fprintf;
use function implode;
use function preg_match;
use function printf;

use const STDERR;

final class PasswordController extends Controller
{
    public const int PASSWORD_LENGTH = 32;

    #[Override]
    public $defaultAction = 'generate';

    public function actionGenerate(int $num = 1): int
    {
        for ($i = 0; $i < $num; ++$i) {
            if ($i > 0) {
                echo "\n";
            }
            printf("New password (%d/%d):\n", $i + 1, $num);

            if (($password = $this->generate()) === '') {
                fprintf(STDERR, "Failed to generate.\n");
                return 1;
            }

            printf("    password = %s\n", $password);
            printf("    hash = %s\n", Password::hash($password));
        }

        return 0;
    }

    protected function generate(): string
    {
        $passwordChars = implode('', [
            '!%&()*+,-./:;<=>?_',
            '0123456789',
            'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
            'abcdefghijklmnopqrstuvwxyz',
        ]);
        $randomizer = new Randomizer();

        while (true) {
            $password = $randomizer->getBytesFromString($passwordChars, self::PASSWORD_LENGTH);

            if (
                preg_match('/[0-9]/', $password) === 1 &&
                preg_match('/[A-Z]/', $password) === 1 &&
                preg_match('/[a-z]/', $password) === 1 &&
                preg_match('/[^0-9A-Za-z]/', $password) === 1
            ) {
                return $password;
            }
        }
    }
}
