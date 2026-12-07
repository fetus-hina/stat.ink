<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\battle\panelItem;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Yii;
use app\models\Battle;

/**
 * @extends BaseWidget<Battle>
 */
final class BattleItem1Widget extends BaseWidget
{
    #[Override]
    public function getBattleEndAt(): ?DateTimeImmutable
    {
        if (($endAt = $this->model->end_at) === null) {
            return null;
        }
        return new DateTimeImmutable($endAt)
            ->setTimezone(new DateTimeZone(Yii::$app->timeZone));
    }

    #[Override]
    public function getIsKO(): ?bool
    {
        return $this->model->is_knock_out;
    }

    #[Override]
    public function getIsWin(): ?bool
    {
        return $this->model->is_win;
    }

    /**
     * @return array{int|null, int|null}
     */
    #[Override]
    public function getKillDeath(): array
    {
        return [
            $this->model->kill,
            $this->model->death,
        ];
    }

    /**
     * @return array<int|string, mixed>
     */
    #[Override]
    public function getLinkRoute(): array
    {
        return [
            'show/battle',
            'screen_name' => $this->model->user->screen_name,
            'battle' => $this->model->id,
        ];
    }

    #[Override]
    public function getMapName(): string
    {
        if (($map = $this->model->map) === null) {
            return Yii::t('app', 'Unknown');
        }
        return Yii::t('app-map', $map->name);
    }

    #[Override]
    public function getRuleName(): string
    {
        if (($rule = $this->model->rule) === null) {
            return Yii::t('app', 'Unknown');
        }
        return Yii::t('app-rule', $rule->name);
    }

    #[Override]
    public function getWeaponName(): string
    {
        if (($weapon = $this->model->weapon) === null) {
            return Yii::t('app', 'Unknown');
        }
        return Yii::t('app-weapon', $weapon->name);
    }
}
