<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use function explode;
use function sprintf;
use function strlen;
use function substr;

/**
 * A change of a dependency between two lock files
 */
final readonly class DependencyChange
{
    /**
     * @param string|null $oldVersion null when the package is added
     * @param string|null $newVersion null when the package is removed
     * @param string|null $repo `owner/repo` on GitHub, when it is known
     */
    public function __construct(
        public string $name,
        public ?string $oldVersion,
        public ?string $newVersion,
        public ?string $repo = null,
        public ?string $releaseNotes = null,
    ) {
    }

    public function withRepo(?string $repo): self
    {
        return new self($this->name, $this->oldVersion, $this->newVersion, $repo, $this->releaseNotes);
    }

    public function withReleaseNotes(?string $releaseNotes): self
    {
        return new self($this->name, $this->oldVersion, $this->newVersion, $this->repo, $releaseNotes);
    }

    /**
     * @see DepsLockfileDiff::isDowngrade()
     */
    public function isDowngrade(): bool
    {
        return DepsLockfileDiff::isDowngrade($this->oldVersion, $this->newVersion);
    }

    /**
     * Returns the change as lines of a Markdown list, with its release notes quoted
     *
     * @param int $notesLimit the most bytes of the release notes to quote
     * @return list<string>
     */
    public function describe(int $notesLimit): array
    {
        $line = sprintf(
            '- %s: %s -> %s',
            $this->name,
            $this->oldVersion ?? '(none)',
            $this->newVersion ?? '(removed)',
        );
        if ($this->repo !== null) {
            $line .= sprintf(' (https://github.com/%s)', $this->repo);
        }

        $lines = [$line];
        $notes = $this->releaseNotes;
        if ($notes !== null && $notes !== '') {
            if (strlen($notes) > $notesLimit) {
                $notes = substr($notes, 0, $notesLimit) . "\n... (truncated)";
            }
            $lines[] = sprintf('  Release notes for %s:', $this->newVersion ?? '?');
            foreach (explode("\n", $notes) as $noteLine) {
                $lines[] = '  > ' . $noteLine;
            }
        }

        return $lines;
    }
}
