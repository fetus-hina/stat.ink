<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Yii;
use app\components\helpers\PasskeyNickname;
use app\components\helpers\TypeHelper;
use app\models\PasskeyAaguid;
use app\models\UserPasskey;
use yii\helpers\ArrayHelper;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

use const SORT_ASC;

final class PasskeyAction extends BaseAction
{
    #[Override]
    public function run(): string
    {
        if (($ident = Yii::$app->user->getIdentity()) === null) {
            throw new ServerErrorHttpException();
        }

        $passkeys = UserPasskey::find()
            ->with(['algorithm'])
            ->andWhere(['user_id' => $ident->id])
            ->orderBy([
                'created_at' => SORT_ASC,
                'id' => SORT_ASC,
            ])
            ->all();

        return $this->controller->render('passkey', [
            'user' => $ident,
            'passkeys' => $passkeys,
            'providerNames' => $this->buildProviderNames($passkeys),
        ]);
    }

    /**
     * @param UserPasskey[] $passkeys
     * @return array<string, string> The names of the passkey providers to show, keyed by AAGUID
     */
    private function buildProviderNames(array $passkeys): array
    {
        $aaguids = ArrayHelper::getColumn($passkeys, 'aaguid');
        if ($aaguids === []) {
            return [];
        }

        $rows = PasskeyAaguid::find()
            ->select(['name', 'aaguid'])
            ->andWhere(['aaguid' => $aaguids])
            ->asArray()
            ->all();

        $names = [];
        foreach ($rows as $row) {
            $aaguid = TypeHelper::string($row['aaguid'] ?? null);
            $name = PasskeyNickname::providerName($aaguid, TypeHelper::stringOrNull($row['name'] ?? null));
            if ($name !== null) {
                $names[$aaguid] = $name;
            }
        }

        return $names;
    }
}
