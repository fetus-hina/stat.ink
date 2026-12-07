<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\web;

use LogicException;
use Override;
use RuntimeException;
use TypeError;
use Yii;
use app\components\helpers\Resource;
use app\components\helpers\TypeHelper;
use yii\base\Component;
use yii\web\ResponseFormatterInterface;

use function array_map;
use function fseek;
use function fwrite;
use function implode;
use function in_array;
use function is_int;
use function is_iterable;
use function is_string;
use function mb_convert_encoding;
use function mb_substitute_character;
use function preg_match;
use function preg_quote;
use function sprintf;
use function str_replace;
use function tmpfile;

use const SEEK_SET;

final class CsvResponseFormatter extends Component implements ResponseFormatterInterface
{
    public const string SEPARATOR_CSV = ',';
    public const string SEPARATOR_TSV = "\t";

    public ?string $separator = null;
    public ?string $inputCharset = null;
    public ?string $outputCharset = null;
    public int|string|null $substituteCharacter = null;
    public ?bool $appendBOM = null;

    #[Override]
    public function format($response): void
    {
        $data = TypeHelper::array($response->data);
        $substituteCharacter = $data['substituteCharacter'] ?? 0x3013;
        $this->separator = TypeHelper::stringOrNull($data['separator'] ?? null) ?? static::SEPARATOR_CSV;
        $this->inputCharset = TypeHelper::stringOrNull($data['inputCharset'] ?? null) ?? Yii::$app->charset;
        $this->outputCharset = TypeHelper::stringOrNull($data['outputCharset'] ?? null) ?? Yii::$app->charset;
        $this->substituteCharacter = is_int($substituteCharacter) || is_string($substituteCharacter)
            ? $substituteCharacter
            : throw new TypeError('The substitute character must be an int or a string');
        $this->appendBOM = (bool)($data['appendBOM'] ?? false);

        // 代替文字
        $substitute = new Resource(
            mb_substitute_character(),
            static function ($old): void {
                mb_substitute_character($old);
            },
        );
        mb_substitute_character($this->substituteCharacter);

        $tmpfile = tmpfile();

        if ($tmpfile === false) {
            throw new RuntimeException('Could not create a temporary file');
        }

        if ($this->appendBOM && in_array($this->outputCharset, ['UTF-8', 'UTF-16', 'UTF-32'], true)) {
            fwrite($tmpfile, mb_convert_encoding("\xfe\xff", $this->outputCharset, 'UTF-16BE'));
        }
        // The actions pass the rows as generators
        $rows = $data['rows'] ?? null;
        if (!is_iterable($rows)) {
            throw new TypeError('The rows must be iterable');
        }
        foreach ($rows as $row) {
            fwrite($tmpfile, $this->formatRow(TypeHelper::array($row)));
            fwrite($tmpfile, mb_convert_encoding("\x0d\x0a", $this->outputCharset, 'UTF-8'));
        }
        fseek($tmpfile, 0, SEEK_SET);
        $response->content = null;
        $response->stream = $tmpfile;

        unset($substitute);
    }

    /**
     * @param array<mixed> $row
     */
    protected function formatRow(array $row): string
    {
        $separator = $this->separator ?? throw new LogicException('The separator is not set');
        $outputCharset = $this->outputCharset ?? throw new LogicException('The output charset is not set');

        $quoteRegex = sprintf('/["\x0d\x0a%s]/', preg_quote($separator, '/'));
        $ret = array_map(
            function (mixed $cell) use ($quoteRegex, $outputCharset): string {
                $text = TypeHelper::stringOrNull($cell) ?? '';
                $utf8 = TypeHelper::string(mb_convert_encoding($text, 'UTF-8', $this->inputCharset));
                if (preg_match($quoteRegex, $text) === 1) {
                    $utf8 = sprintf('"%s"', str_replace('"', '""', $utf8));
                }
                return mb_convert_encoding($utf8, $outputCharset, 'UTF-8');
            },
            $row,
        );
        return implode(
            mb_convert_encoding($separator, $outputCharset, 'ASCII'),
            $ret,
        );
    }
}
