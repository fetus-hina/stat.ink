<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use yii\base\Model;
use yii\db\Query;

use function array_map;
use function usort;

use const NAN;

/**
 * @property-read float $winPct
 */
final class SummarizedWeaponVsWeapon extends Model
{
    /**
     * @var int|null
     */
    public $lhs_weapon_id;
    /**
     * @var int|null
     */
    public $rhs_weapon_id;
    /**
     * @var int|null
     */
    public $battle_count;
    /**
     * @var int|null
     */
    public $win_count;

    /**
     * @var Weapon|false|null
     */
    public $lhsWeapon = false;
    /**
     * @var Weapon|false|null
     */
    public $rhsWeapon = false;

    /**
     * @return list<static>
     */
    public static function find(
        int $weapon_id,
        ?int $rule_id = null,
        ?int $version_id = null,
    ): array {
        $query = new Query()
            ->select([
                'wid1' => 'weapon_id_1',
                'wid2' => 'weapon_id_2',
                'battle_count' => 'SUM([[battle_count]])',
                'win_count' => 'SUM([[win_count]])',
            ])
            ->from(StatWeaponVsWeapon::tableName())
            ->andWhere(['or',
                ['weapon_id_1' => $weapon_id],
                ['weapon_id_2' => $weapon_id],
            ])
            ->groupBy(['weapon_id_1', 'weapon_id_2'])
            ->having(['>=', 'SUM([[battle_count]])', 1]);
        if ($rule_id) {
            $query->andWhere(['rule_id' => $rule_id]);
        }
        if ($version_id) {
            $query->andWhere(['version_id' => $version_id]);
        }

        $weapons = self::getAllWeapons();
        $result = array_map(
            static function ($row) use ($weapon_id, $weapons): self {
                $o = Yii::createObject(['class' => static::class]);
                $wid1 = TypeHelper::int($row['wid1']);
                $wid2 = TypeHelper::int($row['wid2']);
                $wins = TypeHelper::int($row['win_count']);
                $battles = TypeHelper::int($row['battle_count']);
                if ($weapon_id == $wid1) {
                    $o->lhs_weapon_id = $wid1;
                    $o->rhs_weapon_id = $wid2;
                    $o->win_count = $wins;
                    $o->battle_count = $battles;
                } else {
                    $o->lhs_weapon_id = $wid2;
                    $o->rhs_weapon_id = $wid1;
                    $o->win_count = $battles - $wins;
                    $o->battle_count = $battles;
                }
                $o->lhsWeapon = $weapons[$o->lhs_weapon_id] ?? null;
                $o->rhsWeapon = $weapons[$o->rhs_weapon_id] ?? null;
                return $o;
            },
            $query->all(),
        );
        usort($result, static fn ($a, $b): int => ($b->winPct <=> $a->winPct));
        return $result;
    }

    // イーガーローディングもどきとして全ブキリストを取得する

    /**
     * @return array<int, Weapon>
     */
    private static function getAllWeapons(): array
    {
        $list = Weapon::find()
            ->with(['special', 'subweapon', 'type'])
            ->all();
        $ret = [];
        foreach ($list as $weapon) {
            $ret[$weapon->id] = $weapon;
        }
        return $ret;
    }

    public function getWinPct(): float
    {
        return $this->battle_count < 1
            ? NAN
            : (100 * $this->win_count / $this->battle_count);
    }

    public function getLhsWeapon(): ?Weapon
    {
        if ($this->lhsWeapon === false) {
            $this->lhsWeapon = Weapon::findOne(['id' => $this->lhs_weapon_id]);
        }
        return $this->lhsWeapon;
    }

    public function getRhsWeapon(): ?Weapon
    {
        if ($this->rhsWeapon === false) {
            $this->rhsWeapon = Weapon::findOne(['id' => $this->rhs_weapon_id]);
        }
        return $this->rhsWeapon;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['lhs_weapon_id', 'rhs_weapon_id', 'battle_count', 'win_count'], 'required'],
            [['lhs_weapon_id', 'rhs_weapon_id', 'battle_count', 'win_count'], 'integer'],
            [['lhs_weapon_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Weapon::class,
                'targetAttribute' => ['weapon_id_1' => 'id'],
            ],
            [['rhs_weapon_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Weapon::class,
                'targetAttribute' => ['weapon_id_2' => 'id'],
            ],
        ];
    }
}
