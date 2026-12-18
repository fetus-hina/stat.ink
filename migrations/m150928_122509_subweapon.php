<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Subweapon;
use app\models\Weapon;
use yii\db\Migration;

final class m150928_122509_subweapon extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('subweapon', [
            'id' => $this->primaryKey(),
            'key' => $this->string(32)->notNull()->unique(),
            'name' => $this->string(32)->notNull()->unique(),
        ]);
        $this->batchInsert('subweapon', ['key', 'name'], [
            [ 'chasebomb', 'Seeker' ],
            [ 'jumpbeacon', 'Squid Beakon' ],
            [ 'kyubanbomb', 'Suction Bomb' ],
            [ 'pointsensor', 'Point Sensor' ],
            [ 'poison', 'Disruptor' ],
            [ 'quickbomb', 'Burst Bomb' ],
            [ 'splashbomb', 'Splat Bomb' ],
            [ 'splashshield', 'Splash Wall' ],
            [ 'sprinkler', 'Sprinkler' ],
            [ 'trap', 'Ink Mine' ],
        ]);

        $this->execute('ALTER TABLE {{weapon}} ADD COLUMN [[subweapon_id]] INTEGER');
        foreach ($this->makeUpdate() as $tmp) {
            [$weaponId, $subWeaponId] = $tmp;
            $this->update(
                'weapon',
                ['subweapon_id' => $subWeaponId],
                'id = :weapon_id',
                ['weapon_id' => $weaponId],
            );
        }
        $this->addForeignKey('fk_weapon_1', 'weapon', 'subweapon_id', 'subweapon', 'id', 'RESTRICT');
        $this->execute('ALTER TABLE {{weapon}} ALTER COLUMN [[subweapon_id]] SET NOT NULL');

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{weapon}} DROP COLUMN [[subweapon_id]]');
        $this->dropTable('subweapon');

        return true;
    }

    /**
     * @return Generator<int, array{int, int|null}, mixed, void>
     */
    public function makeUpdate(): Generator
    {
        $currentSubweaponId = null;
        $fh = fopen(__FILE__, 'rt');
        if ($fh === false) {
            throw new RuntimeException('Could not open ' . __FILE__);
        }

        fseek($fh, __COMPILER_HALT_OFFSET__, SEEK_SET);
        while (!feof($fh)) {
            $line = rtrim((string)fgets($fh));
            if ($line !== '') {
                if (substr($line, 0, 1) !== ' ') {
                    $currentSubweaponId = TypeHelper::instanceOf(Subweapon::findOne(['key' => $line]), Subweapon::class)->id;
                } else {
                    $line = trim($line);
                    $weaponId = TypeHelper::instanceOf(Weapon::findOne(['key' => $line]), Weapon::class)->id;
                    yield [$weaponId, $currentSubweaponId];
                }
            }
        }
        fclose($fh);
    }
}

// phpcs:disable

__halt_compiler();
chasebomb
    promodeler_mg
    52gal_deco

jumpbeacon
    bold
    dualsweeper_custom
    hokusai
    liter3k_custom
    splatroller_collabo

kyubanbomb
    h3reelgun
    heroroller_replica
    octoshooter_replica
    rapid_deco
    sharp
    splatroller
    splatspinner
    sshooter_collabo

pointsensor
    hotblaster_custom
    prime_collabo
    squiclean_a

poison
    momiji
    l3reelgun
    hotblaster
    hissen

quickbomb
    bucketslosher
    carbon
    heroshooter_replica
    jetsweeper_custom
    l3reelgun_d
    liter3k
    liter3k_scope
    sharp_neo
    sshooter

splashbomb
    dualsweeper
    dynamo_tesla
    herocharger_replica
    nzap85
    prime
    splatcharger
    splatscope
    wakaba

splashshield
    52gal
    96gal_deco
    bamboo14mk1
    barrelspinner
    jetsweeper
    longblaster

sprinkler
    96gal
    dynamo
    nzap89
    pablo
    splatcharger_wakame
    splatscope_wakame

trap
    nova
    pablo_hue
    promodeler_rg
    rapid
    squiclean_b
