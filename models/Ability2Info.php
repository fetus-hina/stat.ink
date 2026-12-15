<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Yii;
use app\enums\WeaponWeight2;
use yii\base\Model;

use function ceil;
use function floor;
use function implode;
use function log;
use function max;
use function min;
use function pow;
use function round;
use function str_contains;
use function version_compare;
use function vsprintf;

/**
 * @property-read bool $isPrimaryOnly
 * @property-read string|null $coefficient
 *
 * @phpstan-type InkResistanceUp array{
 *   slipPerFrame: float,
 *   slipIgnoreFrame: int|null,
 *   slipCap: float,
 *   runSpeed: float,
 *   runSpeedShoot: float,
 *   runSpeedCharge: float|null,
 * }
 * @phpstan-type Damage array{baseDamage: float, damageRate: float, damage: float, damageCap: float}
 * @phpstan-type RunSpeedUp array{runSpeedDUPF: float, runSpeedRatio: float}
 * @phpstan-type SpecialPowerUp array{
 *   durationFrames?: int,
 *   durationRate?: float,
 *   armorDurationFrames1?: int,
 *   armorDurationFrames2?: int,
 *   blastAreaNear?: float,
 *   blastAreaNearRate?: float,
 *   blastAreaFar?: float,
 *   blastAreaFarRate?: float,
 *   inkRadius?: float,
 *   inkRadiusRatio?: float,
 * }
 * @phpstan-type SwimSpeedUp array{swimSpeedDUPF: float, swimSpeedRatio: float}
 */
final class Ability2Info extends Model
{
    public ?Weapon2 $weapon = null;
    public ?SplatoonVersion2 $version = null;
    public ?Ability2 $ability = null;
    public int $primary = 0;
    public int $secondary = 0;
    public bool $haveNinja = false;

    public function getIsPrimaryOnly(): bool
    {
        return $this->ability !== null && $this->ability->primary_only;
    }

    /**
     * @return int<0, 57>
     */
    public function get57Format(): int
    {
        return max(0, min(
            $this->primary * 10 + $this->secondary * 3,
            57,
        ));
    }

    // phpcs:disable
    // https://mntone.minibird.jp/splw/%E3%82%AB%E3%83%86%E3%82%B4%E3%83%AA:%E3%82%AE%E3%82%A2%E3%83%91%E3%83%AF%E3%83%BC
    // phpcs:enable

    public function getCoefficient(): ?string
    {
        $f = Yii::$app->formatter;
        switch ($this->ability->key ?? null) {
            case 'ink_resistance_up':
                if (($values = $this->getInkResistanceUpCoefficient()) === null) {
                    return null;
                }

                $rows = [
                    Yii::t('app-ability2', 'DoT: {perFrame} per frame', [
                        'perFrame' => $f->asDecimal($values['slipPerFrame'], 1),
                    ]),
                ];
                if ($values['slipIgnoreFrame'] !== null) {
                    $rows[] = Yii::t('app-ability2', 'DoT Delay: {frame} frames ({sec} sec.)', [
                        'frame' => $f->asInteger($values['slipIgnoreFrame']),
                        'sec' => $f->asDecimal($values['slipIgnoreFrame'] / 60, 3),
                    ]);
                }
                $rows[] = Yii::t('app-ability2', 'DoT Cap: {damage}', [
                    'damage' => $f->asDecimal($values['slipCap'], 1),
                ]);
                $rows[] = Yii::t('app-ability2', 'Run Speed: {value}', [
                    'value' => Yii::t('app-ability2', 'Default×{pct}', [
                        'pct' => $f->asPercent($values['runSpeed'], 1),
                    ]),
                ]);
                $rows[] = Yii::t('app-ability2', 'Shooting: {value}', [
                    'value' => Yii::t('app-ability2', 'Default×{pct}', [
                        'pct' => $f->asPercent($values['runSpeedShoot'], 1),
                    ]),
                ]);
                if ($values['runSpeedCharge'] !== null) {
                    $rows[] = Yii::t('app-ability2', 'Charging: {value}', [
                        'value' => Yii::t('app-ability2', 'Default×{pct}', [
                            'pct' => $f->asPercent($values['runSpeedCharge'], 1),
                        ]),
                    ]);
                }

                foreach ($rows as $row) {
                    if (str_contains($row, 'DoT')) {
                        $rows[] = Yii::t('app-ability2', '"DoT": "Damage over time"');
                        break;
                    }
                }

                return implode("\n", $rows);

            case 'ink_saver_main':
                if (($value = $this->getInkSaverMainCoefficient()) === null) {
                    return null;
                }
                return Yii::t('app-ability2', 'Default×{pct}', [
                    'pct' => $f->asPercent($value, 2),
                ]);

            case 'ink_saver_sub':
                if (($value = $this->getInkSaverSubCoefficient()) === null) {
                    return null;
                }
                return Yii::t('app-ability2', 'Default×{pct}', [
                    'pct' => $f->asPercent($value, 2),
                ]);

            case 'main_power_up':
                if (($damages = $this->getMainPowerUpCoefficient()) === null) {
                    return null;
                }

                // The damages by the kind of the attack, keyed as getMainPowerUpCoefficient() returns them
                $labels = [
                    '' => null,
                    'H' => 'Horizontal',
                    'V' => 'Vertical',
                    'Sq' => 'Squish',
                    'Long' => 'Long',
                    'Short' => 'Short',
                ];
                $rows = [];
                foreach ($labels as $kind => $label) {
                    if (($damage = $damages[$kind] ?? null) === null) {
                        continue;
                    }

                    $text = Yii::t(
                        'app-ability2',
                        $damage['damageCap'] < $damage['damage']
                            ? 'Damage: {damageCap} = {baseDamage}×{percent} ({damage}, capped)'
                            : 'Damage: {damage} = {baseDamage}×{percent}',
                        [
                            'baseDamage' => $f->asDecimal($damage['baseDamage'], 1),
                            'damage' => $f->asDecimal($damage['damage'], 1),
                            'damageCap' => $f->asDecimal($damage['damageCap'], 1),
                            'percent' => $f->asPercent($damage['damageRate'], 1),
                        ],
                    );
                    $rows[] = $label === null
                        ? $text
                        : vsprintf('(%s) %s', [Yii::t('app-ability2', $label), $text]);
                }

                return implode("\n", $rows);

            case 'run_speed_up':
                if (($values = $this->getRunSpeedUpCoefficient()) === null) {
                    return null;
                }

                return Yii::t('app-ability2', 'Normal: {value}', [
                    'value' => Yii::t('app-ability2', '{pct} ({dupf} DU/f)', [
                        'pct' => $f->asPercent($values['runSpeedRatio'], 1),
                        'dupf' => $f->asDecimal($values['runSpeedDUPF'], 3),
                    ]),
                ]);

            case 'special_charge_up':
                if (($value = $this->getSpecialChargeUpCoefficient()) === null) {
                    return null;
                }
                return Yii::t('app-ability2', 'Default×{pct}', [
                    'pct' => $f->asPercent($value, 2),
                ]);

            case 'special_power_up':
                if (($values = $this->getSpecialPowerUpCoefficient()) === null) {
                    return null;
                }

                $rows = [];
                if (isset($values['durationFrames'], $values['durationRate'])) {
                    $rows[] = Yii::t('app-ability2', 'Duration: {pct} ({sec} sec., {frames} frames)', [
                        'pct' => $f->asPercent($values['durationRate'], 1),
                        'sec' => $f->asDecimal($values['durationFrames'] / 60, 3),
                        'frames' => $f->asInteger($values['durationFrames']),
                    ]);
                }

                if (isset($values['armorDurationFrames1'], $values['armorDurationFrames2'])) {
                    $rows[] = Yii::t('app-ability2', 'Duration: {sec} ({sec1}+{sec2}) sec', [
                        'sec' => $f->asDecimal(
                            ($values['armorDurationFrames1'] + $values['armorDurationFrames2']) / 60,
                            3,
                        ),
                        'sec1' => $f->asDecimal($values['armorDurationFrames1'] / 60, 3),
                        'sec2' => $f->asDecimal($values['armorDurationFrames2'] / 60, 3),
                    ]);
                }

                if (isset($values['blastAreaNear'], $values['blastAreaNearRate'])) {
                    $rows[] = Yii::t('app-ability2', 'Damage R. (near): {pct} ({radius})', [
                        'pct' => $f->asPercent($values['blastAreaNearRate'], 1),
                        'radius' => $f->asDecimal($values['blastAreaNear'], 2),
                    ]);
                }

                if (isset($values['blastAreaFar'], $values['blastAreaFarRate'])) {
                    $rows[] = Yii::t('app-ability2', 'Damage R. (far): {pct} ({radius})', [
                        'pct' => $f->asPercent($values['blastAreaFarRate'], 1),
                        'radius' => $f->asDecimal($values['blastAreaFar'], 2),
                    ]);
                }

                if (isset($values['inkRadius'], $values['inkRadiusRatio'])) {
                    $rows[] = Yii::t('app-ability2', 'Inking R.: {pct} ({radius})', [
                        'pct' => $f->asPercent($values['inkRadiusRatio'], 1),
                        'radius' => $f->asDecimal($values['inkRadius'], 2),
                    ]);
                }

                return implode("\n", $rows);

            case 'swim_speed_up':
                if (($values = $this->getSwimSpeedUpCoefficient()) === null) {
                    return null;
                }

                $rows = [
                    Yii::t('app-ability2', '{pct} ({dupf} DU/f)', [
                        'pct' => $f->asPercent($values['swimSpeedRatio'], 1),
                        'dupf' => $f->asDecimal($values['swimSpeedDUPF'], 3),
                    ]),
                ];
                if ($this->haveNinja) {
                    $rows[] = Yii::t('app-ability2', 'Revised by {ability}', [
                        'ability' => Yii::t('app-ability2', 'Ninja Squid'),
                    ]);
                }

                return implode("\n", $rows);

            default:
                return null;
        }
    }

    /**
     * @return InkResistanceUp|null
     */
    private function getInkResistanceUpCoefficient(): ?array
    {
        if (($gp = $this->get57Format()) === 0) {
            return null;
        }

        $floor = static function (float $value, int $precision): float {
            $fig = pow(10, $precision);
            return floor($value * $fig) / $fig;
        };

        $vTag = $this->version->tag ?? '9999.999.999';
        $slipIgnoreFrame = match (true) {
            version_compare($vTag, '4.3.0', '<') => null,
            version_compare($vTag, '4.4.0', '<') => (int)ceil(self::calcCoefficient($gp, 30, 0, 2 / 3)),
            default => (int)ceil(self::calcCoefficient($gp, 39, 0, 2 / 3)),
        };
        $runSpeed = (static function () use ($gp, $vTag): float {
            if (version_compare($vTag, '4.6.0', '<')) {
                return self::calcCoefficient($gp, 0.72, 0.24, 0.5) / 0.24;
            }

            return self::calcCoefficient($gp, 0.769, 0.24, 0.6) / 0.24;
        })();
        $runSpeedShoot = (static function () use ($gp, $vTag): float {
            if (version_compare($vTag, '4.6.0', '<')) {
                return self::calcCoefficient($gp, 0.40, 0.12, 0.5) / 0.12;
            }

            return self::calcCoefficient($gp, 0.42, 0.12, 0.7) / 0.12;
        })();
        $runSpeedCharge = (function () use ($gp): ?float {
            if ($this->weapon === null) {
                return null;
            }

            return match ($this->weapon->mainReference->key) {
                'splatspinner' => 0.7 * self::calcCoefficient($gp, 1, 0.5) / (0.7 * 0.5),
                'barrelspinner' => 0.6 * self::calcCoefficient($gp, 1, 0.5) / (0.6 * 0.5),
                'hydra', 'nautilus47' => 0.4 * self::calcCoefficient($gp, 1, 0.5) / (0.4 * 0.5),
                'kugelschreiber' => 0.96 * self::calcCoefficient($gp, 1, 0.5) / (0.96 * 0.5),
                default => null,
            };
        })();

        return [
            'slipPerFrame' => $floor(0.3 - self::calcCoefficient($gp, 0.15), 1),
            'slipIgnoreFrame' => $slipIgnoreFrame,
            'slipCap' => round(40 - self::calcCoefficient($gp, 20), 1),
            'runSpeed' => $runSpeed,
            'runSpeedShoot' => $runSpeedShoot,
            'runSpeedCharge' => $runSpeedCharge,
        ];
    }

    private function getInkSaverMainCoefficient(): ?float
    {
        if ($this->weapon === null) {
            return null;
        }

        if (($gp = $this->get57Format()) === 0) {
            return null;
        }

        switch ($this->weapon->mainReference->key) {
            case 'campingshelter':
            case 'dynamo':
            case 'h3reelgun':
            case 'hydra':
            case 'liter4k':
            case 'nova':
            case 'prime':
                if (
                    $this->version !== null &&
                    version_compare($this->version->tag, '1.4.0', '<')
                ) {
                    return self::calcCoefficient($gp, 0.5, 1, 0.5);
                } else {
                    return self::calcCoefficient($gp, 0.5, 1, 0.6);
                }

            default:
                return self::calcCoefficient($gp, 0.55, 1, 0.5);
        }
    }

    private function getInkSaverSubCoefficient(): ?float
    {
        if ($this->weapon === null) {
            return null;
        }

        if (($gp = $this->get57Format()) === 0) {
            return null;
        }

        if (($subKey = $this->weapon->subweapon->key) === '') {
            return null;
        }

        if ($this->version !== null) {
            $vTag = $this->version->tag;
            if (version_compare($vTag, '4.3.0', '<')) {
                // よくわからない
                return null;
            }
        }

        return match ($subKey) {
            'quickbomb' => self::calcCoefficient($gp, 0.8, 1.0, 0.5),
            'poisonmist', 'robotbomb', 'tansanbomb' => self::calcCoefficient($gp, 0.7, 1.0, 0.5),
            'jumpbeacon', 'sprinkler', 'trap' => self::calcCoefficient($gp, 0.6, 1.0, 0.5),
            default => self::calcCoefficient($gp, 0.65, 1.0, 0.5),
        };
    }

    /**
     * Returns the damages by the kind of the attack: "" for a weapon with one kind,
     * "H", "V" and "Sq" (horizontal, vertical, squish) for a roller or a brush, "Long" and "Short" for a Kugelschreiber
     *
     * @return array<string, Damage>|null
     */
    private function getMainPowerUpCoefficient(): ?array
    {
        if ($this->weapon === null || $this->version === null) {
            return null;
        }

        return match ($this->weapon->mainPowerUp->key) {
            'damage' => $this->getMainPowerUpCoefficientIncreaseDamage(
                $this->weapon->mainReference,
                $this->weapon->getWeaponAttack($this->version),
                $this->version,
                $this->get57Format(),
            ),
            default => null,
        };
    }

    /**
     * @param int<0, 57>|null $gp
     * @return array<string, Damage>|null
     */
    private function getMainPowerUpCoefficientIncreaseDamage(
        ?Weapon2 $weapon,
        ?WeaponAttack2 $attack,
        ?SplatoonVersion2 $version,
        ?int $gp,
    ): ?array {
        if ($weapon === null || $attack === null || $version === null || ($gp ?? 0) === 0) {
            return null;
        }

        /**
         * @return Damage
         */
        $calcDamage = static function (
            float $baseDamage,
            float $maxRate,
            float $mid = 0.5,
        ) use ($gp): array {
            $maxDamage = self::damageCap($baseDamage);
            $c = self::calcCoefficient($gp, $maxRate, 1.0);
            $damage = floor($baseDamage * $c * 10.0) / 10.0;
            return [
                'baseDamage' => $baseDamage,
                'damageRate' => $c,
                'damage' => $damage,
                'damageCap' => $maxDamage,
            ];
        };
        /**
         * The damage of a weapon with one kind of attack
         *
         * @return array{'': Damage}
         */
        $single = static fn (float $baseDamage, float $maxRate, float $mid = 0.5): array => [
            '' => $calcDamage($baseDamage, $maxRate, $mid),
        ];

        $baseDamage = (float)$attack->damage;
        switch ($weapon->key) {
            case 'bold':
                return $single(
                    $baseDamage,
                    version_compare($version->tag, '4.3.1', '<') ? 1.2 : 1.25,
                );

            case 'prime':
                if (version_compare($version->tag, '4.6.0', '<')) {
                    return $single($baseDamage, 1.25);
                } elseif (version_compare($version->tag, '5.0.0', '<')) {
                    return $single($baseDamage, 1.216);
                } else {
                    return $single($baseDamage, 1.208);
                }

            case 'l3reelgun':
                return $single(
                    $baseDamage,
                    version_compare($version->tag, '5.1.0', '<') ? 1.3 : 1.24,
                );

            case 'h3reelgun':
                return $single(
                    $baseDamage,
                    version_compare($version->tag, '4.5.0', '<') ? 1.25 : 1.24,
                );

            case 'bottlegeyser':
                return $single(
                    $baseDamage,
                    version_compare($version->tag, '4.3.1', '<') ? 1.2 : 1.3,
                );

            case 'carbon':
            case 'dynamo':
                return [
                    'H' => $calcDamage((float)$attack->damage, 1.15, 0.5),
                    'V' => $calcDamage((float)$attack->damage2, 1.15, 0.5),
                    'Sq' => $calcDamage((float)$attack->damage3, 1.15, 0.5),
                ];

            case 'splatroller':
            case 'variableroller':
                return [
                    'H' => $calcDamage((float)$attack->damage, 1.15, 2 / 3),
                    'V' => $calcDamage((float)$attack->damage2, 1.15, 2 / 3),
                    'Sq' => $calcDamage((float)$attack->damage3, 1.15, 2 / 3),
                ];

            case 'sputtery':
            case 'kelvin525':
            case 'dualsweeper':
            case 'quadhopper_black':
                return $single($baseDamage, 1.2);

            case 'maneuver':
                return $single(
                    $baseDamage,
                    version_compare($version->tag, '4.3.1', '<') ? 1.2 : 1.16,
                    version_compare($version->tag, '4.3.1', '<') ? 0.5 : 0.375,
                );

            case 'splatcharger':
                return $single($baseDamage, 1.2);

            case 'bamboo14mk1':
                return $single(
                    $baseDamage,
                    version_compare($version->tag, '5.1.0', '<') ? 1.2 : 1.19,
                );

            case 'soytuber':
                return $single($baseDamage, 1.5);

            case 'hydra':
                return $single($baseDamage, 1.2);

            case 'kugelschreiber':
                if (version_compare($version->tag, '4.3.1', '<')) {
                    return $single(32.0, 1.2);
                } elseif (version_compare($version->tag, '4.4.0', '<')) {
                    return $single(32.0, 1.1);
                }
                return [
                    'Long' => $calcDamage((float)$attack->damage, 1.1, 0.5),
                    'Short' => $calcDamage((float)$attack->damage2, 1.1, 0.5),
                ];

            case 'sharp':
            case '96gal':
                return $single($baseDamage, 1.25);
        }

        return null;
    }

    /**
     * @return RunSpeedUp|null
     */
    private function getRunSpeedUpCoefficient(): ?array
    {
        if ($this->weapon === null) {
            return null;
        }

        if (($gp = $this->get57Format()) === 0) {
            return null;
        }

        $defaultSpeed = match (self::weaponWeight($this->weapon->mainReference->key)) {
            WeaponWeight2::Light => 1.04,
            WeaponWeight2::Medium => 0.96,
            WeaponWeight2::Heavy => 0.88,
        };
        $c = self::calcCoefficient($gp, 1.44, $defaultSpeed);

        // TODO: 射撃中速度計算

        return [
            'runSpeedDUPF' => $c,
            'runSpeedRatio' => $c / $defaultSpeed,
        ];
    }

    private function getSpecialChargeUpCoefficient(): ?float
    {
        if (($gp = $this->get57Format()) === 0) {
            return null;
        }

        return 1 / self::calcCoefficient($gp, 1.3, 1.0);
    }

    /**
     * @return SpecialPowerUp|null
     */
    private function getSpecialPowerUpCoefficient(): ?array
    {
        if ($this->weapon === null) {
            return null;
        }

        if (($gp = $this->get57Format()) === 0) {
            return null;
        }

        /**
         * @return array{durationFrames: int, durationRate: float}
         */
        $duration = static function (int $baseFrames, int $maxExtends) use ($gp): array {
            $c = (int)ceil(self::calcCoefficient($gp, $baseFrames + $maxExtends, $baseFrames));
            return [
                'durationFrames' => $c,
                'durationRate' => $c / $baseFrames,
            ];
        };
        /**
         * Returns the radius and its ratio to the base
         *
         * @return array{float, float}
         */
        $blastArea = static function (float $base, float $maxExtends) use ($gp): array {
            $c = self::calcCoefficient($gp, $base + $maxExtends, $base);
            return [$c, $c / $base];
        };

        $key = $this->weapon->special->key;
        switch ($key) {
            case 'amefurashi':
                return $duration(480, 120);

            case 'armor':
                if ($this->version !== null && version_compare($this->version->tag, '1.4.0', '<')) {
                    return [
                        'armorDurationFrames1' => 120,
                        'armorDurationFrames2' => (int)ceil(self::calcCoefficient($gp, 540, 360)),
                    ];
                }
                return [
                    'armorDurationFrames1' => (int)ceil(self::calcCoefficient($gp, 60, 120)),
                    'armorDurationFrames2' => (int)ceil(self::calcCoefficient($gp, 540, 360)),
                ];

            case 'bubble':
                // TODO
                break;

            case 'chakuchi':
                // TODO
                break;

            case 'curlingbomb_pitcher':
                return $duration(400, 120);

            case 'jetpack':
                $vTag = $this->version->tag ?? '9999.999.999';
                // The duration, and the blast radii near and far: the base and the maximum extension of each
                [$baseFrames, $extendFrames, $nearBase, $nearExtends, $farBase, $farExtends] = match (true) {
                    version_compare($vTag, '1.3.0', '<') => [480, 120, 6.0, 0.0, 3.0, 0.0],
                    version_compare($vTag, '1.4.0', '<') => [480, 120, 5.0, 0.0, 3.0, 0.0],
                    version_compare($vTag, '4.0.0', '<') => [480, 60, 5.0, 1.5, 2.5, 0.75],
                    default => [450, 60, 5.0, 1.5, 2.5, 0.75],
                };
                [$near, $nearRate] = $blastArea($nearBase, $nearExtends);
                [$far, $farRate] = $blastArea($farBase, $farExtends);
                $inkC = self::calcCoefficient($gp, 4.0, 3.2);
                return [
                    ...$duration($baseFrames, $extendFrames),
                    'blastAreaNear' => $near,
                    'blastAreaNearRate' => $nearRate,
                    'blastAreaFar' => $far,
                    'blastAreaFarRate' => $farRate,
                    'inkRadius' => $inkC,
                    'inkRadiusRatio' => $inkC / 3.2,
                ];

            case 'kyubanbomb_pitcher':
                return $duration(360, 120);

            case 'missile':
                // TODO
                break;

            case 'nicedama':
                // TODO
                break;

            case 'presser':
                return $duration(430, 80);

            case 'quickbomb_pitcher':
                return $duration(360, 120);

            case 'robotbomb_pitcher':
                return $duration(360, 120);

            case 'sphere':
                // TODO
                break;

            case 'splashbomb_pitcher':
                return $duration(360, 120);

            case 'ultrahanko':
                return $duration(540, 120);
        }

        return null;
    }

    /**
     * @return SwimSpeedUp|null
     */
    private function getSwimSpeedUpCoefficient(): ?array
    {
        if ($this->weapon === null) {
            return null;
        }

        if (($gp = $this->get57Format()) === 0) {
            return null;
        }

        /**
         * @return SwimSpeedUp
         */
        $calcSpeed = static function (
            float $min,
            float $maxDiff,
            float $mid = 0.5,
            float $afterK = 1.0,
        ) use ($gp): array {
            $c = self::calcCoefficient($gp, $min + $maxDiff, $min, $mid) * $afterK;
            return [
                'swimSpeedDUPF' => $c,
                'swimSpeedRatio' => $c / $min,
            ];
        };

        $weight = self::weaponWeight($this->weapon->mainReference->key);
        if ($this->version !== null) {
            // イカニンジャをつけていれば 2.3.x までの計算式が特殊になる
            // そうでなければ以降の式と共通
            if ($this->haveNinja && version_compare($this->version->tag, '2.4.0', '<')) {
                return match ($weight) {
                    WeaponWeight2::Light => $calcSpeed(2.016, 0.384, 0.5, 0.9),
                    WeaponWeight2::Medium => $calcSpeed(1.92, 0.48, 0.5, 0.9),
                    WeaponWeight2::Heavy => $calcSpeed(1.728, 0.672, 0.5, 0.9),
                };
            }

            // 4.2.x までで修正する必要があるのは重量級だけ
            if (
                version_compare($this->version->tag, '4.3.0', '<') &&
                $weight === WeaponWeight2::Heavy
            ) {
                return $this->haveNinja
                    ? $calcSpeed(1.728, 0.5376, 0.5, 0.9)
                    : $calcSpeed(1.728, 0.672, 0.5, 1.0);
            }
        }

        return match ($weight) {
            WeaponWeight2::Light => $this->haveNinja
                ? $calcSpeed(2.016, 0.3072, 0.5, 0.9)
                : $calcSpeed(2.016, 0.384, 0.5, 1.0),
            WeaponWeight2::Medium => $this->haveNinja
                ? $calcSpeed(1.92, 0.384, 0.5, 0.9)
                : $calcSpeed(1.92, 0.48, 0.5, 1.0),
            WeaponWeight2::Heavy => $this->haveNinja
                ? $calcSpeed(1.728, 0.5376, 0.64285714285, 0.9)
                : $calcSpeed(1.728, 0.672, 0.64285714285, 1.0),
        };
    }

    /**
     * Returns the largest damage that Main Power Up gives to a weapon of the base damage
     *
     * It is just below 100 / (hits - 1), so that the weapon keeps the number of hits to splat;
     * 300 for a weapon that splats in one hit.
     */
    public static function damageCap(float $baseDamage): float
    {
        if ($baseDamage >= 100.0) {
            return 300.0;
        }

        for ($i = 1;; ++$i) {
            if ($baseDamage > 100.0 / ($i + 1)) {
                return floor(((100.0 / $i) - 0.01) * 10) / 10;
            }
        }
    }

    /**
     * @param int<1, 57> $gp
     */
    private static function calcCoefficient(
        int $gp,
        float $max,
        float $min = 0.0,
        float $mid = 0.5,
    ): float {
        $x = min(0.033 * $gp - 0.00027 * $gp * $gp, 1.0);
        return $min + ($max - $min) * pow($x, log($mid) / log(0.5));
    }

    private static function weaponWeight(string $key): WeaponWeight2
    {
        return match ($key) {
            'bamboo14mk1', 'bold', 'carbon', 'clashblaster', 'hissen', 'nova', 'nzap85', 'pablo', 'promodeler_mg', 'sputtery', 'spygadget', 'wakaba' => WeaponWeight2::Light,
            'campingshelter', 'dynamo', 'explosher', 'hydra', 'liter4k' => WeaponWeight2::Heavy,
            default => WeaponWeight2::Medium,
        };
    }
}
