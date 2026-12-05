<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use app\components\helpers\Blackout;
use app\models\User;

use function count;
use function is_array;
use function range;

final class BlackoutListTest extends Unit
{
    public function testNoBlackout(): void
    {
        $modes = ['standard', 'squad_2', 'squad_3', 'squad_4', 'private'];
        foreach ($modes as $mode) {
            foreach (range(1, 8) as $i) {
                $list = Blackout::getBlackoutTargetList($mode, User::BLACKOUT_NOT_BLACKOUT, $i);
                $this->assertTrue(is_array($list));
                $this->assertEquals(0, count($list));
            }
        }
    }

    public function testAlwaysBlackout(): void
    {
        $modes = ['standard', 'squad_2', 'squad_3', 'squad_4', 'private'];
        foreach ($modes as $mode) {
            foreach (range(1, 8) as $i) {
                $list = Blackout::getBlackoutTargetList($mode, User::BLACKOUT_ALWAYS, $i);
                $this->assertTrue(is_array($list));
                $this->assertEquals(7, count($list));
                foreach (range(1, 8) as $j) {
                    if ($i === $j) {
                        $this->assertNotContains($j, $list);
                    } else {
                        $this->assertContains($j, $list);
                    }
                }
            }
        }
    }

    public function testBlackoutOnNotPrivateMode(): void
    {
        // "not-private" のとき、プラベ以外は7人つぶし
        $modes = ['standard', 'squad_2', 'squad_3', 'squad_4'];
        foreach ($modes as $mode) {
            foreach (range(1, 8) as $i) {
                $list = Blackout::getBlackoutTargetList($mode, User::BLACKOUT_NOT_PRIVATE, $i);
                $this->assertTrue(is_array($list));
                $this->assertEquals(7, count($list));
                foreach (range(1, 8) as $j) {
                    if ($i === $j) {
                        $this->assertNotContains($j, $list);
                    } else {
                        $this->assertContains($j, $list);
                    }
                }
            }
        }

        // プラベの時は誰もつぶさない
        foreach (range(1, 8) as $i) {
            $list = Blackout::getBlackoutTargetList('private', User::BLACKOUT_NOT_PRIVATE, $i);
            $this->assertTrue(is_array($list));
            $this->assertEmpty($list);
        }
    }

    public function testBlackoutEnemyTeamInSquadBattle(): void
    {
        $modes = ['squad_3', 'squad_4'];
        foreach ($modes as $mode) {
            foreach (range(1, 4) as $i) {
                $list = Blackout::getBlackoutTargetList($mode, User::BLACKOUT_NOT_FRIEND, $i);
                $this->assertTrue(is_array($list));
                $this->assertEquals(4, count($list));

                // 自チーム
                foreach (range(1, 4) as $j) {
                    $this->assertNotContains($j, $list);
                }

                // 敵チーム
                foreach (range(5, 8) as $j) {
                    $this->assertContains($j, $list);
                }
            }

            foreach (range(5, 8) as $i) {
                $list = Blackout::getBlackoutTargetList($mode, User::BLACKOUT_NOT_FRIEND, $i);
                $this->assertTrue(is_array($list));
                $this->assertEquals(4, count($list));

                // 自チーム
                foreach (range(5, 8) as $j) {
                    $this->assertNotContains($j, $list);
                }

                // 敵チーム
                foreach (range(1, 4) as $j) {
                    $this->assertContains($j, $list);
                }
            }
        }
    }

    public function testBlackoutEnemyTeamInPrivateBattle(): void
    {
        // プラベは全員消さない
        foreach (range(1, 8) as $i) {
            $list = Blackout::getBlackoutTargetList('private', User::BLACKOUT_NOT_FRIEND, $i);
            $this->assertTrue(is_array($list));
            $this->assertEmpty($list);
        }
    }

    public function testBlackoutEnemyTeamInOtherMode(): void
    {
        $modes = ['standard', 'squad_2'];
        foreach ($modes as $mode) {
            foreach (range(1, 8) as $i) {
                $list = Blackout::getBlackoutTargetList($mode, User::BLACKOUT_NOT_FRIEND, $i);
                $this->assertTrue(is_array($list));
                $this->assertEquals(7, count($list));
                foreach (range(1, 8) as $j) {
                    if ($i === $j) {
                        $this->assertNotContains($j, $list);
                    } else {
                        $this->assertContains($j, $list);
                    }
                }
            }
        }
    }
}
