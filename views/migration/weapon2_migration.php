<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Special2;
use app\models\Subweapon2;
use app\models\WeaponType2;
use yii\web\View;

/**
 * @var View $this
 * @var string $className the new migration class name without namespace
 * @var string|null $namespace the new migration class namespace
 */

$sub = implode(', ', array_map(
    static fn (Subweapon2 $model): string => $model->key,
    Subweapon2::find()->orderBy(['key' => SORT_ASC])->all(),
));

$special = implode(', ', array_map(
    static fn (Special2 $model): string => $model->key,
    Special2::find()->orderBy(['key' => SORT_ASC])->all(),
));

$type = implode(', ', array_map(
    static fn (WeaponType2 $type): string => $type->key,
    WeaponType2::find()->orderBy(['key' => SORT_ASC])->all(),
));
?>
<?= $this->renderFile(__DIR__ . '/migration.php', [
    'className' => $className,
    'namespace' => $namespace,
    'inTransaction' => true,
    'traits' => [
        'app\components\db\WeaponMigration',
    ],
    'upCode' => implode("\n", [
        'foreach ($this->getWeapons() as $weaponData) {',
        '    $this->upWeapon(...$weaponData);',
        '}',
        '',
        'return true;',
    ]),
    'downCode' => implode("\n", [
        'foreach ($this->getWeapons() as $weaponData) {',
        '    $this->downWeapon($weaponData[0]);',
        '}',
        '',
        'return true;',
    ]),
    'extraCode' => implode("\n", [
        'public function getWeapons(): array',
        '{',
        "    // type: {$type}",
        "    // sub: {$sub}",
        "    // special: {$special}",
        '    return [',
        "        ['key', 'Name', 'type', 'sub', 'special', 'main_ref', 'reskin_of', 42],",
        "        ['key', 'Name', 'type', 'sub', 'special', 'main_ref', 'reskin_of', 42],",
        "        ['key', 'Name', 'type', 'sub', 'special', 'main_ref', 'reskin_of', 42],",
        "        ['key', 'Name', 'type', 'sub', 'special', 'main_ref', 'reskin_of', 42],",
        '    ];',
        '}',
    ]),
]) ?>
