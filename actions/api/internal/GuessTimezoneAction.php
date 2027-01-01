<?php

/**
 * @copyright Copyright (C) 2019-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\internal;

use Yii;
use app\components\helpers\UserTimeZone;
use app\enums\HttpStatus;
use yii\base\Action;
use yii\web\Response;

final class GuessTimezoneAction extends Action
{
    public function run(): void
    {
        $resp = Yii::$app->response;
        $resp->format = Response::FORMAT_JSON;
        $resp->charset = 'UTF-8';
        if ((($data = $this->makeData()) ?? []) !== []) {
            $resp->data = $data;
        } else {
            $resp->statusCode = HttpStatus::InternalServerError->value;
            $resp->data = [
                'error' => 'Could not guess your time zone',
            ];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function makeData(): ?array
    {
        if ((($geoip = UserTimeZone::guessByGeoIPEx()) ?? []) === []) {
            return null;
        }

        return [
            'geoip' => $geoip[1],
            'guessed' => [
                'identifier' => $geoip[0]->identifier,
                'name' => Yii::t('app-tz', $geoip[0]->name),
                'name_en' => $geoip[0]->name,
            ],
        ];
    }
}
