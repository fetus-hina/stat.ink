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
use app\models\Battle2;

use function sprintf;

/**
 * @extends BaseWidget<Battle2>
 */
final class BattleItem2Widget extends BaseWidget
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
        if ($this->model->isGachi) {
            return $this->model->is_knockout;
        }
        return null;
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
            'show-v2/battle',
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
        return Yii::t('app-map2', $map->name);
    }

    #[Override]
    public function getRuleName(): string
    {
        if (($rule = $this->model->rule) === null) {
            return Yii::t('app', 'Unknown');
        }
        return Yii::t('app-rule2', $rule->name);
    }

    #[Override]
    public function getWeaponName(): string
    {
        if (($weapon = $this->model->weapon) === null) {
            return Yii::t('app', 'Unknown');
        }
        return Yii::t('app-weapon2', $weapon->name);
    }

    #[Override]
    protected function renderKillDeathHtml(): string
    {
        if ($this->model->kill_or_assist !== null) {
            return sprintf(
                '%s: %d',
                Yii::t('app-results', 'Kill or Assist'),
                $this->model->kill_or_assist,
            );
        }
        return parent::renderKillDeathHtml();
    }
}
