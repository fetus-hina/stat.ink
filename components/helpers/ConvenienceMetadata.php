<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use InvalidArgumentException;

use function array_first;
use function is_array;
use function is_int;
use function is_string;
use function preg_match;
use function strtolower;
use function trim;

/**
 * Reads the FIDO Convenience Metadata Service (C-MDS) BLOB for the names of the
 * passkey providers
 *
 * The data is for display only, never for security decisions.
 *
 * @see https://fidoalliance.org/specs/mds/fido-convenience-metadata-service-v1.0-ps-20250521.html
 * @see https://github.com/passkeydeveloper/passkey-authenticator-aaguids/wiki/RP-Fallback
 */
final class ConvenienceMetadata
{
    /**
     * Any UUID-shaped AAGUID: the AAGUIDs do not always follow RFC 4122 versions
     */
    private const string AAGUID_REGEX = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /**
     * Reads a serial number ("no") stored as text
     *
     * @return int|null null unless the text is a positive integer of at most 18 digits
     */
    public static function parseSerial(string $text): ?int
    {
        $text = trim($text);

        return preg_match('/^[1-9][0-9]{0,17}$/', $text) === 1 ? (int)$text : null;
    }

    /**
     * Tells whether a BLOB is newer than the local copy
     *
     * The serial number increases strictly on every change, so a BLOB whose serial
     * number is not larger, e.g. a stale copy from a cache, must not replace the
     * local copy.
     *
     * @phpstan-assert-if-false !null $localSerial
     */
    public static function isNewer(int $serial, ?int $localSerial): bool
    {
        return $localSerial === null || $serial > $localSerial;
    }

    /**
     * @return array{serial: int, names: array<string, string>} The serial number ("no")
     *   and the names keyed by the lowercase AAGUID; the entries without a valid AAGUID
     *   or a name are left out
     * @throws InvalidArgumentException if the BLOB is not an object, has no positive serial
     *                                  number, or has no usable entry
     */
    public static function parseBlob(mixed $blob): array
    {
        if (!is_array($blob)) {
            throw new InvalidArgumentException('The BLOB is not an object');
        }

        $serial = $blob['no'] ?? null;
        if (!is_int($serial) || $serial < 1) {
            throw new InvalidArgumentException('The BLOB has no valid serial number');
        }

        $names = [];
        foreach ($blob as $aaguid => $entry) {
            if (!is_string($aaguid) || preg_match(self::AAGUID_REGEX, $aaguid) !== 1 || !is_array($entry)) {
                continue;
            }

            $name = self::parseName($entry);
            if ($name !== null) {
                $names[strtolower($aaguid)] = $name;
            }
        }

        if ($names === []) {
            throw new InvalidArgumentException('The BLOB has no usable entry');
        }

        return [
            'serial' => $serial,
            'names' => $names,
        ];
    }

    /**
     * Takes the name for display from an entry: "en-US", then "en", then the first
     * name in another language
     *
     * @param array<mixed> $entry
     * @return string|null null if the entry has no name
     */
    public static function parseName(array $entry): ?string
    {
        $friendlyNames = $entry['friendlyNames'] ?? null;
        if (!is_array($friendlyNames)) {
            return null;
        }

        $byLanguage = [];
        foreach ($friendlyNames as $language => $name) {
            $name = is_string($name) ? trim($name) : '';
            if ($name !== '') {
                $byLanguage[strtolower((string)$language)] ??= $name;
            }
        }

        return $byLanguage['en-us'] ?? $byLanguage['en'] ?? array_first($byLanguage);
    }
}
