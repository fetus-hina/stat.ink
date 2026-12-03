<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use app\actions\api\info\Ability3Action;
use app\actions\api\info\BossSalmonid3Action;
use app\actions\api\info\Gear2Action;
use app\actions\api\info\GearAction;
use app\actions\api\info\Medal3Action;
use app\actions\api\info\SalmonEvent3Action;
use app\actions\api\info\SalmonTitle3Action;
use app\actions\api\info\SalmonUniform3Action;
use app\actions\api\info\Stage2Action;
use app\actions\api\info\Stage3Action;
use app\actions\api\info\Weapon2Action;
use app\actions\api\info\Weapon3Action;
use app\actions\api\info\WeaponAction;
use app\components\web\Controller;

final class ApiInfoController extends Controller
{
    #[Override]
    public $layout = 'main';

    /**
     * @inheritdoc
     */
    #[Override]
    public function actions()
    {
        return [
            'ability3' => Ability3Action::class,
            'boss-salmonid3' => BossSalmonid3Action::class,
            'gear-clothing' => [
                'class' => GearAction::class,
                'type' => 'clothing',
            ],
            'gear-headgear' => [
                'class' => GearAction::class,
                'type' => 'headgear',
            ],
            'gear-shoes' => [
                'class' => GearAction::class,
                'type' => 'shoes',
            ],
            'gear2-clothing' => [
                'class' => Gear2Action::class,
                'type' => 'clothing',
            ],
            'gear2-headgear' => [
                'class' => Gear2Action::class,
                'type' => 'headgear',
            ],
            'gear2-shoes' => [
                'class' => Gear2Action::class,
                'type' => 'shoes',
            ],
            'medal3' => Medal3Action::class,
            'salmon-event3' => SalmonEvent3Action::class,
            'salmon-title3' => SalmonTitle3Action::class,
            'salmon-uniform3' => SalmonUniform3Action::class,
            'stage2' => Stage2Action::class,
            'stage3' => Stage3Action::class,
            'weapon' => WeaponAction::class,
            'weapon2' => Weapon2Action::class,
            'weapon3' => Weapon3Action::class,
        ];
    }
}
