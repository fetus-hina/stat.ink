<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\GitHelper;
use app\components\helpers\TypeHelper;
use yii\db\ColumnSchema;
use yii\db\Schema;
use yii\db\TableSchema;
use yii\gii\generators\model\Generator;
use yii\web\View;

/**
 * @var Generator $generator
 * @var TableSchema $tableSchema
 * @var View $this
 * @var array<string, array{string, string, bool}> $relations list of relations (name => [code, class name, has many])
 * @var array<string, string> $labels list of attribute labels
 * @var string $className class name
 * @var string $queryClassName query class name
 * @var string $tableName full table name
 * @var string[] $rules list of validation rules
 */

$path = Yii::getAlias('@app/models/' . $className . '.php');

// The type accepted on assignment, when it differs from the type read from the DB
$writeType = static fn (ColumnSchema $column): ?string => match ($column->type) {
  Schema::TYPE_DECIMAL => 'float|string',
  Schema::TYPE_DATE,
  Schema::TYPE_DATETIME,
  Schema::TYPE_TIME,
  Schema::TYPE_TIMESTAMP => 'string|ExpressionInterface',
  default => null,
};
// The native name of the PHP type of a column, which ColumnSchema::$phpType gives as gettype() does
$nativeTypeName = static fn (string $type): string => match ($type) {
  'integer' => 'int',
  'boolean' => 'bool',
  'double' => 'float',
  default => $type,
};
$nullable = static fn (ColumnSchema $column, ?string $type): ?string => $type !== null && $column->allowNull
  ? $type . '|null'
  : $type;
// A hasOne relation is non-null only when its link is a foreign key of this table whose columns are all NOT NULL
$relationNullable = static function (string $code, bool $hasMany) use ($tableSchema): bool {
  if ($hasMany || preg_match('/->hasOne\(\s*[\w\\\\]+::class(?:Name\(\))?,\s*\[(.*?)\]\s*\)/s', $code, $match) !== 1) {
    return !$hasMany;
  }

  preg_match_all("/'(\\w+)'\\s*=>\\s*'(\\w+)'/", $match[1], $pairs, PREG_SET_ORDER);
  $link = [];
  foreach ($pairs as [, $refColumn, $ownColumn]) {
    $link[$ownColumn] = $refColumn;
  }
  // The pairs of a foreign key may come in another order
  ksort($link);

  foreach ($tableSchema->foreignKeys as $foreignKey) {
    $foreignKey = TypeHelper::array($foreignKey);
    unset($foreignKey[0]);
    ksort($foreignKey);
    if ($link !== [] && $foreignKey === $link) {
      return array_any(
        array_keys($link),
        static fn (string $column): bool => $tableSchema->getColumn($column)->allowNull ?? true,
      );
    }
  }

  return true;
};
$useExpressionInterface = array_any(
  $tableSchema->columns,
  static fn (ColumnSchema $column): bool => str_contains((string)$writeType($column), 'ExpressionInterface'),
);

echo "<?php\n";
echo "\n";
?>
/**
 * @copyright Copyright (C) <?= GitHelper::getCopyrightYear($path) ?> AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace <?= TypeHelper::string($generator->ns) ?>;

use Override;
use Yii;
<?php if ($generator->db !== 'db'): ?>
use app\components\helpers\TypeHelper;
<?php endif; ?>
use yii\db\ActiveQuery;
use <?= ltrim($generator->baseClass, '\\') ?>;
<?php if ($generator->db !== 'db'): ?>
use yii\db\Connection;
<?php endif; ?>
<?php if ($useExpressionInterface): ?>
use yii\db\ExpressionInterface;
<?php endif; ?>

/**
 * This is the model class for table "<?= $generator->generateTableName($tableName) ?>".
 *
<?php foreach ($tableSchema->columns as $column): ?>
<?php $columnReadType = $nullable($column, $column->type === Schema::TYPE_DECIMAL ? 'numeric-string' : $nativeTypeName($column->phpType)); ?>
<?php if (($columnWriteType = $nullable($column, $writeType($column))) === null): ?>
 * @property <?= "{$columnReadType} \${$column->name}\n" ?>
<?php else: ?>
 * @property-read <?= "{$columnReadType} \${$column->name}\n" ?>
 * @property-write <?= "{$columnWriteType} \${$column->name}\n" ?>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($relations !== []): ?>
 *
<?php foreach ($relations as $name => $relation): ?>
 * @property <?= $relation[1] . ($relation[2] ? '[]' : '') . ($relationNullable($relation[0], $relation[2]) ? '|null' : '') . ' $' . lcfirst($name) . "\n" ?>
<?php endforeach; ?>
<?php endif; ?>
 */
final class <?= $className ?> extends <?= preg_replace('!^.+\x5c([^\x5c]+)!', '$1', $generator->baseClass) . "\n" ?>
{
    #[Override]
    public static function tableName(): string
    {
        return '<?= $generator->generateTableName($tableName) ?>';
    }
<?php if ($generator->db !== 'db'): ?>

    #[Override]
    public static function getDb(): Connection
    {
        return TypeHelper::instanceOf(Yii::$app->get('<?= TypeHelper::string($generator->db) ?>'), Connection::class);
    }
<?php endif; ?>

    #[Override]
    public function rules(): array
    {
        return [<?= "\n            " . preg_replace('/::className\(\)/', '::class', implode(",\n            ", $rules)) . ",\n        " ?>];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
<?php foreach ($labels as $name => $label): ?>
            <?= "'$name' => " . $generator->generateString($label) . ",\n" ?>
<?php endforeach; ?>
        ];
    }
<?php foreach ($relations as $name => $relation): ?>

    public function get<?= $name ?>(): ActiveQuery
    {
        <?= preg_replace('/::className\(\)/', '::class', $relation[0]) . "\n" ?>
    }
<?php endforeach; ?>
<?php if (!TypeHelper::isBlank($queryClassName)): ?>
<?php
    $queryClassFullName = $generator->ns === $generator->queryNs ? $queryClassName : '\\' . TypeHelper::string($generator->queryNs) . '\\' . $queryClassName;
    echo "\n";
?>
    #[Override]
    public static function find(): <?= $queryClassFullName ?>
    {
        return new <?= $queryClassFullName ?>(get_called_class());
    }
<?php endif; ?>
}
