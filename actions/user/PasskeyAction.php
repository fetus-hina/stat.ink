<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\UserPasskey;
use yii\db\Query;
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
            'aaguidInfo' => $this->buildAaguidInfo($passkeys),
        ]);
    }

    /**
     * @param UserPasskey[] $passkeys
     * @return array<string, array{name: string, mime_type: ?string, base64_data: ?string}>
     */
    private function buildAaguidInfo(array $passkeys): array
    {
        $aaguids = ArrayHelper::getColumn($passkeys, 'aaguid');
        if ($aaguids === []) {
            return [];
        }

        $theme = Yii::$app->theme->isDarkTheme ? 'dark' : 'light';

        $rows = new Query()
            ->select([
                'aaguid' => '{{pa}}.[[aaguid]]',
                'name' => '{{pa}}.[[name]]',
                'mime_type' => '{{pai}}.[[mime_type]]',
                'base64_data' => "REPLACE(ENCODE({{pai}}.[[data]], 'base64'), E'\\n', '')",
            ])
            ->from(['pa' => '{{%passkey_aaguid}}'])
            ->leftJoin(
                ['pai' => '{{%passkey_aaguid_icon}}'],
                '{{pa}}.[[aaguid]] = {{pai}}.[[aaguid]] AND {{pai}}.[[theme]] = :theme',
                [':theme' => $theme],
            )
            ->andWhere(['{{pa}}.[[aaguid]]' => $aaguids])
            ->all();

        $info = [];
        foreach ($rows as $row) {
            $info[TypeHelper::string($row['aaguid'])] = [
                'name' => TypeHelper::string($row['name']),
                'mime_type' => TypeHelper::stringOrNull($row['mime_type']),
                'base64_data' => TypeHelper::stringOrNull($row['base64_data']),
            ];
        }

        return $info;
    }
}
