<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\Battle3Helper;
use app\models\Ability3;
use app\models\Battle3;
use app\models\Battle3PlayedWith;
use app\models\BattlePlayer3;
use app\models\BattleTricolorPlayer3;
use yii\helpers\ArrayHelper;
use yii\web\View;

/**
 * @var Battle3 $model
 * @var View $this
 */

$allPlayers = match ($model->rule?->key) {
  'tricolor' => BattleTricolorPlayer3::find()
    ->with(
      ArrayHelper::toFlatten([
        [
            'crown',
            'species',
            'splashtagTitle',
            'weapon',
            'weapon.mainweapon',
            'weapon.special',
            'weapon.subweapon',
            'weapon.weapon3Aliases',
        ],
        array_map(
          static fn (string $base): array => [
            "{$base}",
            "{$base}.ability",
            "{$base}.gearConfigurationSecondary3s",
            "{$base}.gearConfigurationSecondary3s.ability",
          ],
          ['clothing', 'headgear', 'shoes'],
        ),
      ]),
    )
    ->andWhere(['battle_id' => $model->id])
    ->orderBy(['id' => SORT_ASC])
    ->all(),
  default => BattlePlayer3::find()
    ->with(
      ArrayHelper::toFlatten([
        [
            'crown',
            'species',
            'splashtagTitle',
            'weapon',
            'weapon.mainweapon',
            'weapon.special',
            'weapon.subweapon',
            'weapon.weapon3Aliases',
        ],
        array_map(
          static fn (string $base): array => [
            "{$base}",
            "{$base}.ability",
            "{$base}.gearConfigurationSecondary3s",
            "{$base}.gearConfigurationSecondary3s.ability",
          ],
          ['clothing', 'headgear', 'shoes'],
        ),
      ]),
    )
    ->andWhere(['battle_id' => $model->id])
    ->orderBy(['id' => SORT_ASC])
    ->all(),
};

if ($allPlayers === []) {
  return;
}

$filterPlayers = static function (array $players, bool $ourTeam, int $team): array {
  $filtered = [];
  foreach ($players as $p) {
    if ($p instanceof BattlePlayer3) {
      if ($p->is_our_team === $ourTeam) {
        $filtered[] = $p;
      }
    } elseif ($p instanceof BattleTricolorPlayer3) {
      if ($p->team === $team) {
        $filtered[] = $p;
      }
    } else {
      throw new LogicException('Unexpected player');
    }
  }

  usort(
    $filtered,
    static fn (BattlePlayer3|BattleTricolorPlayer3 $a, BattlePlayer3|BattleTricolorPlayer3 $b): int => ($a->rank_in_team ?: 5) <=> ($b->rank_in_team ?: 5)
      ?: ($b->kill ?: -1) <=> ($a->kill ?: -1)
      ?: ($b->kill_or_assist ?: -1) <=> ($a->kill_or_assist ?: -1)
      ?: ($b->inked ?: -1) <=> ($a->inked ?: -1)
      ?: $a->id <=> $b->id,
  );

  return $filtered;
};

$abilities = ArrayHelper::map(
  Ability3::find()->orderBy(['rank' => SORT_ASC])->all(),
  'key',
  static fn (Ability3 $v): Ability3 => $v,
);

$tmpCount = count(
  array_filter(
    $allPlayers,
    static fn (BattlePlayer3|BattleTricolorPlayer3 $p): bool => !$p->is_me &&
      $p->name !== null &&
      $p->number !== null,
  ),
);

/**
 * @var array<string, array<int|string, Battle3PlayedWith>> $playedWith
 */
$playedWith = [];
if ($tmpCount > 0) {
  $playedWith = ArrayHelper::index(
    Battle3PlayedWith::find()
      ->andWhere(['user_id' => $model->user_id])
      ->andWhere(
        array_merge(
          ['or'],
          array_map(
            static fn (BattlePlayer3|BattleTricolorPlayer3 $p): array => [
              'name' => $p->name,
              'number' => $p->number,
            ],
            array_filter(
              $allPlayers,
              static fn (BattlePlayer3|BattleTricolorPlayer3 $p): bool => !$p->is_me &&
                $p->name !== null &&
                $p->number !== null,
            ),
          ),
        ),
      )
      ->limit(7)
      ->all(),
    'number',
    'name',
  );
}
unset($tmpCount);

$result = $model->result;
echo $this->render('//show-v3/battle/players/players', [
  'abilities' => $abilities,
  'battle' => $model,
  'ourTeamFirst' => $result === null || $result->is_win !== false,
  'ourTeamPlayers' => $filterPlayers($allPlayers, true, 1),
  'playedWith' => $playedWith,
  'theirTeamPlayers' => $filterPlayers($allPlayers, false, 2),
  'thirdTeamPlayers' => $filterPlayers($allPlayers, false, 3),
  'weaponMatchingGroup' => Battle3Helper::getWeaponMatchingGroup($model),
  'weaponMatchingGroupVersion' => Battle3Helper::getWeaponMatchingGroupVersion($model),
]);
