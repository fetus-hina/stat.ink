<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use yii\helpers\StringHelper;

/**
 * This view is used by console/controllers/MigrateController.php
 * The following variables are available in this view:
 *
 * @var string $className the new migration class name without namespace
 * @var string|null $namespace the new migration class namespace
 * @var string[]|null $traits
 * @var bool $inTransaction
 * @var string|null $upCode
 * @var string|null $downCode
 * @var string|null $extraCode
 */

$inTransaction = ($inTransaction ?? false) === true;
$upFuncName = $inTransaction ? 'safeUp' : 'up';
$downFuncName = $inTransaction ? 'safeDown' : 'down';

$codeFmt = static fn (?string $code, int $indent): string => ($code === null || $code === '')
    ? ''
    : implode(
        "\n",
        array_map(
            static fn (string $line): string => rtrim(str_repeat(' ', $indent) . $line),
            explode("\n", $code),
        ),
    ) . "\n";

$uses = [
    Migration::class,
    Override::class,
];
if (isset($traits)) {
    $traits = array_unique((array)$traits);
    $uses = array_merge(
        $uses,
        array_map(
            static fn (string $trait): string => ltrim($trait, '\\'),
            $traits,
        ),
    );
}
sort($uses);
$uses = array_unique($uses);

echo "<?php\n";
echo "\n";
echo "/**\n";
echo ' * @copyright Copyright (C) 2015-' . new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo'))->format('Y') . " AIZAWA Hina\n";
echo " * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT\n";
echo " */\n";
echo "\n";
echo "declare(strict_types=1);\n";

if ($namespace !== null && $namespace !== '') {
    echo "\n";
    echo "namespace {$namespace};\n";
}
?>

<?php foreach ($uses as $use) { ?>
use <?= $use ?>;
<?php } ?>

final class <?= $className ?> extends Migration
{
<?php if (isset($traits) && $traits !== []) { ?>
<?php foreach ($traits as $trait) { ?>
    use <?= StringHelper::basename($trait) ?>;
<?php } ?>

<?php } ?>
    /**
     * @inheritdoc
     */
    #[Override]
    public function <?= $upFuncName ?>()
    {
<?= $codeFmt($upCode ?? null, 8) ?>
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function <?= $downFuncName ?>()
    {
<?= $codeFmt($downCode ?? null, 8) ?>
    }
<?php if (isset($extraCode)) { ?>

<?= $codeFmt($extraCode, 4) ?>
<?php } ?>
}
