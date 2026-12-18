<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\web;

use Override;
use RuntimeException;
use app\components\helpers\TypeHelper;
use yii\base\Component;
use yii\web\ResponseFormatterInterface;

use function fseek;
use function fwrite;
use function is_iterable;
use function json_encode;
use function tmpfile;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const SEEK_SET;

final class IkalogJsonResponseFormatter extends Component implements ResponseFormatterInterface
{
    #[Override]
    public function format($response): void
    {
        $rows = TypeHelper::array($response->data)['rows'] ?? null;
        if (!is_iterable($rows)) {
            throw new RuntimeException('The response data has no rows');
        }

        $tmpfile = tmpfile();

        if ($tmpfile === false) {
            throw new RuntimeException('Could not create a temporary file');
        }

        foreach ($rows as $row) {
            fwrite($tmpfile, $this->formatRow(TypeHelper::array($row)) . "\x0d\x0a");
        }
        fseek($tmpfile, 0, SEEK_SET);
        $response->content = null;
        $response->stream = $tmpfile;
    }

    /**
     * @param array<mixed> $row
     */
    protected function formatRow(array $row): string
    {
        return json_encode($row, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
