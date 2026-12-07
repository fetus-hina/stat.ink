<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\battle\panelItem;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Yii;
use app\models\Battle3;

use function sprintf;
use function vsprintf;

/**
 * @extends BaseWidget<Battle3>
 */
final class BattleItem3Widget extends BaseWidget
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
        return $this->model->is_knockout;
    }

    #[Override]
    public function getIsWin(): ?bool
    {
        if (($result = $this->model->result) !== null) {
            return $result->is_win;
        }

        return null;
    }

    #[Override]
    public function getIsDraw(): ?bool
    {
        if (($result = $this->model->result) !== null) {
            return $result->key === 'draw';
        }

        return null;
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
            'show-v3/battle',
            'screen_name' => $this->model->user->screen_name,
            'battle' => $this->model->uuid,
        ];
    }

    #[Override]
    public function getMapName(): string
    {
        if (($map = $this->model->map) === null) {
            return Yii::t('app', 'Unknown');
        }
        return Yii::t('app-map3', $map->name);
    }

    #[Override]
    public function getRuleName(): string
    {
        $rule = $this->model->rule;
        $lobby = $this->model->lobby;
        if ($rule === null && $lobby === null) {
            return Yii::t('app', 'Unknown');
        }

        return vsprintf('%s - %s', [
            $rule !== null ? Yii::t('app-rule3', $rule->name) : Yii::t('app', 'Unknown'),
            $lobby !== null ? Yii::t('app-lobby3', $lobby->name) : Yii::t('app', 'Unknown'),
        ]);
    }

    #[Override]
    public function getWeaponName(): string
    {
        if (($weapon = $this->model->weapon) === null) {
            return Yii::t('app', 'Unknown');
        }
        return Yii::t('app-weapon3', $weapon->name);
    }

    #[Override]
    public function getWeaponIcon(): ?string
    {
        return null;
    }

    #[Override]
    public function getSubSpIcon(): ?string
    {
        return null;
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
