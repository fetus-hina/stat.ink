<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\fest;

use DateTimeImmutable;
use Override;
use Yii;
use app\models\FestViewForm;
use app\models\Splatfest;
use app\models\SplatfestBattleSummary;
use app\models\SplatfestTeam;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function array_map;
use function array_values;

use const SORT_ASC;

/**
 * @property-read list<array{at: int|false, alpha: int, bravo: int}> $results
 */
final class ViewAction extends BaseAction
{
    public ?Splatfest $fest = null;
    public ?SplatfestTeam $alpha = null;
    public ?SplatfestTeam $bravo = null;

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->doInit();
    }

    private function doInit(): void
    {
        if (($form = $this->createAndValidateRequestForm()) === false) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }
        $this->fest = Splatfest::find()
            ->innerJoinWith('region', false)
            ->andWhere([
                '{{region}}.[[key]]' => $form->region,
                '{{splatfest}}.[[order]]' => $form->order,
            ])
            ->limit(1)
            ->one();
        if ($this->fest === null) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }
        $this->alpha = SplatfestTeam::findOne(['fest_id' => $this->fest->id, 'team_id' => 1]);
        $this->bravo = SplatfestTeam::findOne(['fest_id' => $this->fest->id, 'team_id' => 2]);
        if ($this->alpha === null || $this->bravo === null) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }
    }

    private function createAndValidateRequestForm(): FestViewForm|false
    {
        $req = Yii::$app->request;
        $model = FestViewForm::validateData(
            [
                'region' => $req->get('region'),
                'order' => $req->get('order'),
            ],
        );
        if ($model->validate()) {
            return $model;
        }
        return false;
    }

    #[Override]
    public function run(): string
    {
        return $this->controller->render('view', [
            'fest' => $this->fest,
            'alpha' => $this->alpha,
            'bravo' => $this->bravo,
            'results' => $this->results,
        ]);
    }

    /**
     * @return list<array{at: int|false, alpha: int, bravo: int}>
     */
    public function getResults(): array
    {
        $query = SplatfestBattleSummary::find()
            ->andWhere(['{{splatfest_battle_summary}}.[[fest_id]]' => $this->fest?->id])
            ->orderBy(['{{splatfest_battle_summary}}.[[timestamp]]' => SORT_ASC]);

        return array_values(array_map(
            static fn (SplatfestBattleSummary $a): array => [
                'at' => new DateTimeImmutable($a->timestamp)->getTimestamp(),
                'alpha' => $a->alpha_win + $a->bravo_lose,
                'bravo' => $a->bravo_win + $a->alpha_lose,
            ],
            $query->all(),
        ));
    }
}
