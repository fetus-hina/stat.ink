<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Generator;
use Override;
use Yii;
use app\models\User;
use yii\web\BadRequestHttpException;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

use function is_scalar;

final class Download2Action extends BaseAction
{
    private User $user;

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function run(): array
    {
        if (!$user = Yii::$app->user->getIdentity()) {
            throw new ServerErrorHttpException();
        }
        $this->user = $user;

        $type = Yii::$app->request->get('type');
        if (is_scalar($type)) {
            switch ((string)$type) {
                case 'ikalog-csv':
                    return $this->runIkaLogCsv();

                case 'csv':
                    return $this->runCsv();

                // case 'ikalog-json':
                //     return $this->runIkaLogJson();
            }
        }
        throw new BadRequestHttpException(
            Yii::t(
                'yii',
                'Invalid data received for parameter "{param}".',
                ['param' => 'type'],
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function runIkaLogCsv(): array
    {
        $charsets = [
            'de-DE' => [ 'ISO-8859-1', 'ISO-8859-1' ],
            'es-ES' => [ 'ISO-8859-1', 'ISO-8859-1' ],
            'es-MX' => [ 'ISO-8859-1', 'ISO-8859-1' ],
            'fr-CA' => [ 'ISO-8859-1', 'ISO-8859-1' ],
            'fr-FR' => [ 'ISO-8859-1', 'ISO-8859-1' ],
            'it-IT' => [ 'ISO-8859-1', 'ISO-8859-1' ],
            'ja-JP' => [ 'CP932', 'Shift_JIS' ],
            'ko-KR' => [ 'CP949', 'EUC-KR' ],
            'nl-NL' => [ 'ISO-8859-1', 'ISO-8859-1' ],
            'ru-RU' => [ 'CP1251', 'Windows-1251' ],
            'zh-CN' => [ 'CP936', 'gb2312' ],
            'zh-TW' => [ 'BIG-5', 'big5' ],
        ];
        $charset = $charsets[Yii::$app->language] ?? ['UTF-8', 'UTF-8'];

        $resp = Yii::$app->response;
        $resp->setDownloadHeaders(
            'statink-ikalog-2.csv',
            'text/csv; charset=' . $charset[1],
            false,
            null,
        );
        $resp->format = 'csv';
        $battles = $this->user->getBattle2s()
            ->with(['rule', 'map'])
            ->orderBy('{{battle2}}.[[id]] ASC');
        $generator = static function () use ($battles): Generator {
            foreach ($battles->each() as $battle) {
                yield $battle->toIkaLogCsv();
            }
        };

        return [
            'inputCharset' => 'UTF-8',
            'outputCharset' => $charset[0],
            'rows' => $generator(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function runCsv(): array
    {
        $resp = Yii::$app->response;
        $resp->setDownloadHeaders('statink-2.csv', 'text/csv; charset=UTF-8', false, null);
        $resp->format = 'csv';
        $battles = $this->user->getBattle2s()
            ->with(['lobby', 'mode', 'rule', 'map', 'weapon', 'rank', 'rankAfter'])
            ->orderBy('{{battle2}}.[[id]] ASC');
        $generator = static function () use ($battles): Generator {
            yield [
                Yii::t('app', 'Date Time'),
                Yii::t('app', 'Date Time'),
                Yii::t('app', 'Lobby'),
                Yii::t('app', 'Mode'),
                Yii::t('app', 'Stage'),
                Yii::t('app', 'Weapon'),
                Yii::t('app-results', 'Result'),
                Yii::t('app-results', 'Knockout'),
                Yii::t('app', 'Team ID'),
                Yii::t('app', 'Rank'),
                Yii::t('app', 'Rank (After)'),
                Yii::t('app', 'Power Level'),
                Yii::t('app', 'League Power'),
                Yii::t('app', 'Level'),
                Yii::t('app-results', 'Kills'),
                Yii::t('app-results', 'Deaths'),
                Yii::t('app-results', 'k+a'),
                Yii::t('app-results', 'Specials'),
                Yii::t('app-results', 'Inked'),
                Yii::t('app', 'X Power'),
                Yii::t('app', 'X Power (after)'),
            ];
            foreach ($battles->each() as $battle) {
                yield $battle->toCsvArray();
            }
        };

        return [
            'inputCharset' => 'UTF-8',
            'outputCharset' => 'UTF-8',
            'appendBOM' => true,
            'rows' => $generator(),
        ];
    }

    // private function runIkaLogJson()
    // {
    //     $resp = Yii::$app->response;
    //     $resp->setDownloadHeaders('statink-ikalog.json', 'application/octet-stream', false, null);
    //     $resp->format = 'ikalog-json';
    //     $battles = $this->user->getBattles()
    //         ->with([
    //             'rule', 'map', 'weapon', 'rank', 'rankAfter',
    //             'battlePlayers', 'battlePlayers.rank', 'battlePlayers.weapon',
    //         ])
    //         ->orderBy('{{battle}}.[[id]] ASC');
    //     $generator =  function () use ($battles) {
    //         foreach ($battles->each() as $battle) {
    //             yield $battle->toIkaLogJson();
    //         }
    //     };

    //     return [
    //         'rows' => $generator(),
    //     ];
    // }
}
