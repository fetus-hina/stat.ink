<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

/**
 * This is the template for generating the ActiveQuery class.
 *
 * It follows the default template of yii2-gii (src/generators/model/default/query.php), and generates the code to
 * the coding standard of this project. The type of the records is given as the generic type of ActiveQuery in place
 * of the overrides of all() and one() for the PHPDoc.
 */

declare(strict_types=1);

use app\components\helpers\GitHelper;
use app\components\helpers\TypeHelper;
use yii\gii\generators\model\Generator;
use yii\web\View;

/**
 * @var Generator $generator
 * @var View $this
 * @var string $className class name
 * @var string $modelClassName related model class name
 */

$queryNs = TypeHelper::string($generator->queryNs);
$path = Yii::getAlias('@' . str_replace('\\', '/', $queryNs)) . '/' . $className . '.php';
$queryBaseClass = ltrim($generator->queryBaseClass, '\\');

echo "<?php\n";
echo "\n";
?>
/**
 * @copyright Copyright (C) <?= GitHelper::getCopyrightYear($path) ?> AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace <?= $queryNs ?>;

<?php if ($generator->ns !== $generator->queryNs): ?>
use <?= TypeHelper::string($generator->ns) . '\\' . $modelClassName ?>;
<?php endif; ?>
use <?= $queryBaseClass ?>;

/**
 * This is the ActiveQuery class for [[<?= $modelClassName ?>]].
 *
 * @extends <?= preg_replace('!^.+\x5c([^\x5c]+)!', '$1', $queryBaseClass) ?><<?= $modelClassName ?>>
 */
final class <?= $className ?> extends <?= preg_replace('!^.+\x5c([^\x5c]+)!', '$1', $queryBaseClass) . "\n" ?>
{
}
