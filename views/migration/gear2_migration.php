<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\models\Ability2;
use app\models\Brand2;
use yii\base\View;

/**
 * @var View $this
 * @var string $className the new migration class name without namespace
 * @var string|null $namespace the new migration class namespace
 */

$ability = implode(', ', array_map(
    static fn (Ability2 $model): string => $model->key,
    Ability2::find()->orderBy(['key' => SORT_ASC])->all(),
));

$brand = implode(', ', array_map(
    static fn (Brand2 $model): string => $model->key,
    Brand2::find()->orderBy(['key' => SORT_ASC])->all(),
));
?>
<?= $this->renderFile(__DIR__ . '/migration.php', [
    'className' => $className,
    'namespace' => $namespace,
    'inTransaction' => true,
    'traits' => [
        'app\components\db\GearMigration',
    ],
    'upCode' => implode("\n", [
        'foreach ($this->getGears() as $gearData) {',
        '    $this->upGear2(...$gearData);',
        '}',
        '',
        'return true;',
    ]),
    'downCode' => implode("\n", [
        'foreach ($this->getGears() as $gearData) {',
        '    $this->downGear2($gearData[0]);',
        '}',
        '',
        'return true;',
    ]),
    'extraCode' => implode("\n", [
        'public function getGears(): array',
        '{',
        '    // types: headgear, clothing, shoes',
        "    // brands: {$brand}",
        "    // abilities: {$ability}",
        '    return [',
        '        [',
        "            static::name2key('Name'),",
        "            'Name',",
        "            'type',",
        "            'brand',",
        "            'ability',",
        '            null, // splatnet ID',
        '        ],',
        '    ];',
        '}',
    ]),
]) ?>
