<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m261203_120007_fix_http_client_hint_value extends Migration
{
    /**
     * Turns the values stored as JSON strings (the JSON encoded twice) into the objects they encode
     *
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->execute(<<<'SQL'
            UPDATE {{%http_client_hint}}
            SET [[value]] = ([[value]] #>> '{}')::jsonb
            WHERE jsonb_typeof([[value]]) = 'string'
            SQL);

        return true;
    }

    /**
     * Turns the objects back into the JSON strings, as the old code stored them
     *
     * The strings encode the same JSON but are not the same as the ones the old code stored: jsonb
     * puts a space after the colons and the commas, and sorts the keys by their lengths. The values
     * are not read anywhere, and the hashes that find the same hints are kept in another column.
     *
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->execute(<<<'SQL'
            UPDATE {{%http_client_hint}}
            SET [[value]] = to_jsonb([[value]]::text)
            WHERE jsonb_typeof([[value]]) = 'object'
            SQL);

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%http_client_hint}}',
        ];
    }
}
