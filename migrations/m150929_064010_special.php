<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Special;
use app\models\Weapon;
use yii\db\Migration;

final class m150929_064010_special extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('special', [
            'id' => $this->primaryKey(),
            'key' => $this->string(32)->notNull()->unique(),
            'name' => $this->string(32)->notNull()->unique(),
        ]);
        $this->batchInsert('special', ['key', 'name'], [
            [ 'barrier', 'Bubbler' ],
            [ 'bombrush', 'Bomb Rush' ],
            [ 'daioika', 'Kraken' ],
            [ 'megaphone', 'Killer Wail' ],
            [ 'supersensor', 'Echolocator' ],
            [ 'supershot', 'Inkzooka' ],
            [ 'tornado', 'Inkstrike' ],
        ]);

        $this->execute('ALTER TABLE {{weapon}} ADD COLUMN [[special_id]] INTEGER');
        foreach ($this->makeUpdate() as $tmp) {
            [$weaponId, $specialId] = $tmp;
            $this->update(
                'weapon',
                ['special_id' => $specialId],
                'id = :weapon_id',
                ['weapon_id' => $weaponId],
            );
        }
        $this->addForeignKey('fk_weapon_2', 'weapon', 'special_id', 'special', 'id', 'RESTRICT');
        $this->execute('ALTER TABLE {{weapon}} ALTER COLUMN [[special_id]] SET NOT NULL');

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{weapon}} DROP COLUMN [[special_id]]');
        $this->dropTable('special');

        return true;
    }

    /**
     * @return Generator<int, array{int, int|null}, mixed, void>
     */
    public function makeUpdate(): Generator
    {
        $currentSpecialId = null;
        $fh = fopen(__FILE__, 'rt');
        if ($fh === false) {
            throw new RuntimeException('Could not open ' . __FILE__);
        }

        fseek($fh, __COMPILER_HALT_OFFSET__, SEEK_SET);
        while (!feof($fh)) {
            $line = rtrim((string)fgets($fh));
            if ($line !== '') {
                if (substr($line, 0, 1) !== ' ') {
                    $currentSpecialId = TypeHelper::instanceOf(Special::findOne(['key' => $line]), Special::class)->id;
                } else {
                    $line = trim($line);
                    $weaponId = TypeHelper::instanceOf(Weapon::findOne(['key' => $line]), Weapon::class)->id;
                    yield [$weaponId, $currentSpecialId];
                }
            }
        }
        fclose($fh);
    }
}

// phpcs:disable

__halt_compiler();
barrier
    hissen
    hotblaster_custom
    pablo_hue
    rapid
    squiclean_a
    wakaba

bombrush
    herocharger_replica
    heroshooter_replica
    rapid_deco
    sharp
    splatcharger
    splatscope
    sshooter

daioika
    96gal_deco
    hokusai
    jetsweeper_custom
    l3reelgun_d
    liter3k_custom
    splatroller_collabo

megaphone
    52gal
    bamboo14mk1
    bold
    dualsweeper_custom
    heroroller_replica
    hotblaster
    l3reelgun
    splatcharger_wakame
    splatroller
    splatscope_wakame

supersensor
    96gal
    dualsweeper
    dynamo
    h3reelgun
    liter3k
    liter3k_scope
    momiji
    nzap85

supershot
    carbon
    nova
    octoshooter_replica
    prime_collabo
    promodeler_mg
    sharp_neo
    splatspinner
    squiclean_b
    sshooter_collabo

tornado
    52gal_deco
    barrelspinner
    bucketslosher
    dynamo_tesla
    jetsweeper
    longblaster
    nzap89
    pablo
    prime
    promodeler_rg
