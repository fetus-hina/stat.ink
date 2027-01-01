<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\gii\model;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionAttribute;
use ReflectionClass;
use SplFileInfo;
use app\attributes\Behavior;
use app\attributes\CustomQuery;
use app\attributes\Extendable;
use app\attributes\ExternalLabels;
use app\attributes\ExternalRules;
use app\attributes\Implement;
use app\attributes\InjectTo;

use function array_map;
use function in_array;
use function is_dir;
use function str_replace;
use function strcmp;
use function strlen;
use function substr;
use function trait_exists;
use function usort;

/**
 * A trait that the gii model generator uses in the models named by its #[InjectTo]
 */
final readonly class InjectedTrait
{
    /**
     * @param class-string $name The name of the trait
     * @param list<class-string> $targets The models that use the trait
     * @param list<class-string> $interfaces The interfaces that the models implement with the trait
     * @param list<Behavior> $behaviors The behaviors that the models attach with the trait, in their order
     * @param string|null $query The query class that find() of the models returns, given by #[CustomQuery]
     * @param bool $declaresFind Whether the trait, or a trait that it uses, declares find()
     * @param list<ExternalRules> $rules The methods that give the rules of the models, in their order
     * @param list<ExternalLabels> $labels The methods that give the attribute labels of the models, in their order
     * @param bool $extendable Whether the models are declared without final, given by #[Extendable]
     */
    public function __construct(
        public string $name,
        public array $targets,
        public array $interfaces,
        public array $behaviors = [],
        public ?string $query = null,
        public bool $declaresFind = false,
        public array $rules = [],
        public array $labels = [],
        public bool $extendable = false,
    ) {
    }

    /**
     * Reads the attributes of a trait, or returns null if it is not a trait with #[InjectTo]
     */
    public static function fromTrait(string $name): ?self
    {
        if (!trait_exists($name)) {
            return null;
        }

        $reflection = new ReflectionClass($name);
        $injectTo = $reflection->getAttributes(InjectTo::class)[0] ?? null;
        if ($injectTo === null) {
            return null;
        }

        $implement = $reflection->getAttributes(Implement::class)[0] ?? null;
        $query = $reflection->getAttributes(CustomQuery::class)[0] ?? null;

        return new self(
            $reflection->getName(),
            $injectTo->newInstance()->targetClasses,
            $implement?->newInstance()->interfaces ?? [],
            array_map(
                static fn (ReflectionAttribute $behavior): Behavior => $behavior->newInstance(),
                $reflection->getAttributes(Behavior::class),
            ),
            $query?->newInstance()->class,
            $reflection->hasMethod('find'),
            array_map(
                static fn (ReflectionAttribute $rules): ExternalRules => $rules->newInstance(),
                $reflection->getAttributes(ExternalRules::class),
            ),
            array_map(
                static fn (ReflectionAttribute $labels): ExternalLabels => $labels->newInstance(),
                $reflection->getAttributes(ExternalLabels::class),
            ),
            $reflection->getAttributes(Extendable::class) !== [],
        );
    }

    /**
     * Finds the traits with #[InjectTo] in a directory of a namespace and its subdirectories, sorted by name
     *
     * @return list<self>
     */
    public static function findIn(string $directory, string $namespace): array
    {
        if (!is_dir($directory)) {
            return [];
        }

        $results = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
        foreach ($files as $file) {
            if (!$file instanceof SplFileInfo || !$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $subNamespace = str_replace('/', '\\', substr($file->getPath(), strlen($directory)));
            $trait = self::fromTrait($namespace . $subNamespace . '\\' . $file->getBasename('.php'));
            if ($trait !== null) {
                $results[] = $trait;
            }
        }

        usort($results, static fn (self $a, self $b): int => strcmp($a->name, $b->name));

        return $results;
    }

    public function shortName(): string
    {
        return new ReflectionClass($this->name)->getShortName();
    }

    /**
     * @param string $className The fully qualified name of a model class
     */
    public function injectsInto(string $className): bool
    {
        return in_array($className, $this->targets, true);
    }
}
