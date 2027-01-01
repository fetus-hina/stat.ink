<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\gii\model;

/**
 * The methods of the traits that a generated method returning an array (rules(), attributeLabels()) takes its
 * elements from, given by #[ExternalRules] or #[ExternalLabels]
 */
final readonly class ExternalMethods
{
    /**
     * @param list<string> $before The methods whose elements come before the generated elements
     * @param list<string> $after The methods whose elements come after the generated elements
     * @param string|null $replace The method whose array is returned in place of the generated elements
     */
    public function __construct(
        public array $before = [],
        public array $after = [],
        public ?string $replace = null,
    ) {
    }
}
