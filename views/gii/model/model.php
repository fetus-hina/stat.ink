<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

/**
 * This is the template for generating the model class of a specified table.
 *
 * It follows the default template of yii2-gii (src/generators/model/default/model.php) section by section,
 * and generates the code to the coding standard of this project:
 *
 * - strict_types, final classes, native types and #[Override]
 * - Imports in place of fully qualified names, ::class in place of ::className(), and self::class for the class itself
 * - Column types as PHPStan reads them: numeric-string for decimal columns, mixed for JSON columns,
 *   ArrayExpression for array columns, and separate read and write types for the columns that accept expressions
 * - Nullable types for nullable columns and for hasOne relations that may find nothing
 * - The model class of each relation as the generic type of ActiveQuery
 * - The traits in models/traits with #[InjectTo] that name the model, the interfaces of their #[Implement],
 *   behaviors() from their #[Behavior], find() for the query class of their #[CustomQuery], and the rules and labels
 *   from the methods of their #[ExternalRules] and #[ExternalLabels]
 *
 * The ENUM constants and methods, and the column comments of the default template are not generated.
 */

declare(strict_types=1);

use app\attributes\Behavior;
use app\components\gii\model\Generator;
use app\components\gii\model\InjectedTrait;
use app\components\helpers\GitHelper;
use app\components\helpers\TypeHelper;
use yii\db\ColumnSchema;
use yii\db\Schema;
use yii\db\TableSchema;
use yii\web\View;

/**
 * @var Generator $generator
 * @var TableSchema $tableSchema
 * @var View $this
 * @var array<string, array{string, string, bool}> $relations list of relations (name => [code, class name, has many])
 * @var array<string, string> $labels list of attribute labels (name => label)
 * @var string $className class name
 * @var string $tableName full table name
 * @var string[] $rules list of validation rules
 * @var string|false $queryClassName query class name, or false if the query class is not generated
 */

$path = Yii::getAlias('@' . str_replace('\\', '/', TypeHelper::string($generator->ns)) . '/' . $className . '.php');
$hasCustomDb = $generator->db !== 'db';

// The type read from the DB. ColumnSchema::$phpType gives the type name as gettype() does
$readType = static fn (ColumnSchema $column): string => match (true) {
  // Yii reads an array column (PostgreSQL) as an ArrayExpression
  Generator::isArrayColumn($column) => 'ArrayExpression',
  $column->type === Schema::TYPE_DECIMAL => 'numeric-string',
  // Yii decodes a JSON column to any value: an array, but also a string when the column holds a JSON string
  $column->type === Schema::TYPE_JSON => 'mixed',
  $column->phpType === 'integer' => 'int',
  $column->phpType === 'boolean' => 'bool',
  $column->phpType === 'double' => 'float',
  default => (string)$column->phpType,
};
// The type accepted on assignment, when it differs from the type read from the DB
$writeType = static fn (ColumnSchema $column): ?string => match (true) {
  Generator::isArrayColumn($column) => 'array<mixed>|ExpressionInterface',
  default => match ($column->type) {
    Schema::TYPE_DECIMAL => 'float|string',
    Schema::TYPE_DATE,
    Schema::TYPE_DATETIME,
    Schema::TYPE_TIME,
    Schema::TYPE_TIMESTAMP => 'string|ExpressionInterface',
    default => null,
  },
};
// mixed includes null
$nullable = static fn (ColumnSchema $column, ?string $type): ?string => match (true) {
  $type === null, $type === 'mixed', !$column->allowNull => $type,
  default => $type . '|null',
};
// A hasOne relation is non-null only when its link is a foreign key of this table whose columns are all NOT NULL
$relationNullable = static function (string $code, bool $hasMany) use ($tableSchema): bool {
  if ($hasMany || preg_match('/->hasOne\(\s*[\w\\\\]+::class,\s*\[(.*?)\]\s*\)/s', $code, $match) !== 1) {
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

// References to the class itself, as in the rules and relations of a self-referencing table, use self::class
$selfReference = static fn (string $code): string => (string)preg_replace(
  '/(?<![\\w\\\\])' . preg_quote($className, '/') . '::class\b/',
  'self::class',
  $code,
);

$useArrayExpression = array_any(
  $tableSchema->columns,
  static fn (ColumnSchema $column): bool => $readType($column) === 'ArrayExpression',
);
$useExpressionInterface = array_any(
  $tableSchema->columns,
  static fn (ColumnSchema $column): bool => str_contains((string)$writeType($column), 'ExpressionInterface'),
);
// The query class, imported when it is in another namespace: the one written by hand that the #[CustomQuery] of a
// trait gives, or the one that gii generates
$customQuery = $generator->getCustomQuery($className);
if ($customQuery !== null) {
  $queryClass = (string)preg_replace('/^.*\\\\/', '', $customQuery);
  $queryClassImport = $customQuery !== TypeHelper::string($generator->ns) . '\\' . $queryClass ? $customQuery : null;
} else {
  $queryClass = TypeHelper::isBlank($queryClassName) ? null : (string)$queryClassName;
  $queryClassImport = $queryClass !== null && $generator->ns !== $generator->queryNs
    ? TypeHelper::string($generator->queryNs) . '\\' . $queryClass
    : null;
}

// The traits with #[InjectTo] that name this model, and the interfaces they implement with #[Implement]
$traits = $generator->getInjectedTraits($className);
$interfaces = $generator->getImplementedInterfaces($className);
$shortName = static fn (string $name): string => (string)preg_replace('/^.*\\\\/', '', $name);
$implements = array_map($shortName, $interfaces);
// The behaviors of their #[Behavior], whose classes are imported
$behaviorClasses = array_values(array_unique(array_map(
  static fn (Behavior $behavior): string => $behavior->class,
  $generator->getModelBehaviors($className),
)));
$behaviors = $generator->generateModelBehaviors($className);

$modelNs = TypeHelper::string($generator->ns);
$imports = array_filter([
  'Override',
  $hasCustomDb || $generator->enableI18N ? 'Yii' : null,
  $hasCustomDb ? 'app\\components\\helpers\\TypeHelper' : null,
  $queryClassImport,
  $relations !== [] ? 'yii\\db\\ActiveQuery' : null,
  ltrim($generator->baseClass, '\\'),
  $useArrayExpression ? 'yii\\db\\ArrayExpression' : null,
  $hasCustomDb ? 'yii\\db\\Connection' : null,
  $useExpressionInterface ? 'yii\\db\\ExpressionInterface' : null,
  ...array_map(static fn (InjectedTrait $trait): string => $trait->name, $traits),
  // An interface or a behavior in the namespace of the model needs no import
  ...array_filter(
    [...$interfaces, ...$behaviorClasses],
    static fn (string $class): bool => $class !== $modelNs . '\\' . $shortName($class),
  ),
], static fn (?string $import): bool => $import !== null);
$imports = array_unique($imports);
sort($imports, SORT_STRING);

// The classes of the namespace that the model refers to by their short names
$localNames = array_values(array_unique([
  $className,
  ...array_map(static fn (array $relation): string => $relation[1], array_values($relations)),
  ...($queryClass !== null && $queryClassImport === null ? [$queryClass] : []),
]));
$conflicts = Generator::findNameConflicts($imports, $localNames);
if ($conflicts !== []) {
  throw new RuntimeException(sprintf(
    'The imports of %s take the names already in use: %s. Rename the traits, interfaces or behaviors of it.',
    $className,
    implode(', ', $conflicts),
  ));
}

// A model is final, unless a trait of it has #[Extendable]
$declaration = sprintf(
  '%sclass %s extends %s',
  $generator->isExtendable($className) ? '' : 'final ',
  $className,
  $shortName($generator->baseClass),
);
if ($implements !== []) {
  // PSR-12: a list of implements that does not fit on the line puts one interface on each line
  $declaration = strlen($declaration . ' implements ' . implode(', ', $implements)) <= 120
    ? $declaration . ' implements ' . implode(', ', $implements)
    : $declaration . " implements\n    " . implode(",\n    ", $implements);
}

echo "<?php\n";
echo "\n";
?>
/**
 * @copyright Copyright (C) <?= GitHelper::getCopyrightYear($path) ?> AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace <?= TypeHelper::string($generator->ns) ?>;

<?php foreach ($imports as $import): ?>
use <?= $import ?>;
<?php endforeach; ?>

/**
 * This is the model class for table "<?= $generator->generateTableName($tableName) ?>".
 *
<?php foreach ($tableSchema->columns as $column): ?>
<?php $columnReadType = $nullable($column, $readType($column)); ?>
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
<?= $declaration . "\n" ?>
{
<?php foreach ($traits as $trait): ?>
    use <?= $trait->shortName() ?>;
<?php endforeach; ?>
<?php if ($traits !== []): ?>

<?php endif; ?>
    #[Override]
    public static function tableName(): string
    {
        return '<?= $generator->generateTableName($tableName) ?>';
    }
<?php if ($hasCustomDb): ?>

    #[Override]
    public static function getDb(): Connection
    {
        return TypeHelper::instanceOf(Yii::$app->get('<?= TypeHelper::string($generator->db) ?>'), Connection::class);
    }
<?php endif; ?>
<?php if ($behaviors !== []): ?>

    #[Override]
    public function behaviors(): array
    {
        return [
            <?= implode(",\n            ", $behaviors) ?>,
        ];
    }
<?php endif; ?>

    #[Override]
    public function rules(): array
    {
        return <?= Generator::generateReturnedArray(
          $generator->getExternalRules($className),
          array_values(array_map($selfReference, $rules)),
        ) ?>;
    }

    #[Override]
    public function attributeLabels(): array
    {
        return <?= Generator::generateReturnedArray(
          $generator->getExternalLabels($className),
          array_map(
            static fn (string $name, string $label): string => "'$name' => " . $generator->generateString($label),
            array_keys($labels),
            array_values($labels),
          ),
        ) ?>;
    }
<?php foreach ($relations as $name => $relation): ?>

    /**
     * @return ActiveQuery<<?= $relation[1] === $className ? 'self' : $relation[1] ?>>
     */
    public function get<?= $name ?>(): ActiveQuery
    {
        <?= $selfReference($relation[0]) . "\n" ?>
    }
<?php endforeach; ?>
<?php if ($queryClass !== null): ?>

    #[Override]
    public static function find(): <?= $queryClass . "\n" ?>
    {
        return new <?= $queryClass ?>(self::class);
    }
<?php endif; ?>
}
