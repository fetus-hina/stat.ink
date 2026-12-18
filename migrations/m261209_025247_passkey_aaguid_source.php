<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\db\Now;

/**
 * Records where the name of each passkey provider came from, and imports the
 * snapshot of the legacy community list (AAGUIDs and names only)
 *
 * The community list returns an empty object from 2027-01-06, and its entries
 * may not all move to FIDO C-MDS. The rows taken from it so far, and the rows
 * of the snapshot, are marked "community". The update command overwrites them
 * with the names it takes from C-MDS, which take precedence, and marks those
 * rows "cmds".
 *
 * @see https://github.com/fetus-hina/stat.ink/issues/2235
 */
final class m261209_025247_passkey_aaguid_source extends Migration
{
    private const string CSV_PATH = '@app/data/passkey/legacy-aaguid.csv';

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        // The default marks the existing rows. It stays so that the code before this
        // migration can still insert rows (e.g. a rollback of the deployment); the
        // current code always names the source
        $this->addColumn(
            '{{%passkey_aaguid}}',
            'source',
            $this->string(16)->notNull()->defaultValue('community')
                ->append("CHECK ([[source]] IN ('cmds', 'community'))"),
        );

        $this->importLegacyList();

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        // The rows imported from the snapshot stay: they cannot be told apart from
        // the rows that existed before, and they are valid data without the column
        $this->dropColumn('{{%passkey_aaguid}}', 'source');

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%passkey_aaguid}}',
        ];
    }

    private function importLegacyList(): void
    {
        $now = new Now();
        $rows = $this->readLegacyList();
        $time = $this->beginCommand('insert ' . count($rows) . ' rows into {{%passkey_aaguid}} (if absent)');
        foreach ($rows as [$aaguid, $name]) {
            // Never overwrites a row: in production every row exists already
            $this->db->createCommand()
                ->upsert(
                    '{{%passkey_aaguid}}',
                    [
                        'aaguid' => $aaguid,
                        'name' => $name,
                        'source' => 'community',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    false,
                )
                ->execute();
        }
        $this->endCommand($time);
    }

    /**
     * Reads the snapshot: a CSV of AAGUID and name without a header, whose rows that
     * start with "#" before the data rows are comments
     *
     * Kept inside the migration so that the result does not change with the code.
     *
     * @return list<array{string, string}>
     */
    private function readLegacyList(): array
    {
        $path = Yii::getAlias(self::CSV_PATH);
        $fh = fopen($path, 'r');
        if ($fh === false) {
            throw new RuntimeException("Unable to read {$path}");
        }

        try {
            $rows = [];
            while (($row = fgetcsv($fh, escape: '')) !== false) {
                if ($row === [null]) {
                    // blank line
                    continue;
                }

                if ($rows === [] && str_starts_with((string)$row[0], '#')) {
                    continue;
                }

                if (count($row) !== 2 || !is_string($row[0]) || !is_string($row[1])) {
                    throw new RuntimeException('Invalid row in ' . $path . ': ' . implode(',', $row));
                }

                $rows[] = [$row[0], $row[1]];
            }

            return $rows;
        } finally {
            fclose($fh);
        }
    }
}
