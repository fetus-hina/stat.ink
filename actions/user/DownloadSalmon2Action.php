<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Generator;
use Override;
use Yii;
use app\models\Salmon2;
use yii\web\BadRequestHttpException;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction;

use function is_scalar;

use const SORT_ASC;

final class DownloadSalmon2Action extends ViewAction
{
    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function run(): array
    {
        $type = Yii::$app->request->get('type');
        if (is_scalar($type)) {
            switch ((string)$type) {
                case 'csv':
                    return $this->runCsv();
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
    private function runCsv(): array
    {
        if (!$user = Yii::$app->user->identity) {
            throw new ServerErrorHttpException();
        }

        $resp = Yii::$app->response;
        $resp->setDownloadHeaders('salmon.csv', 'text/csv; charset=UTF-8', false, null);
        $resp->format = 'csv';
        $query = $user->getSalmonResults()
            ->with([
                'bossAppearances',
                'failReason',
                'players',
                'players.bossKills',
                'players.special',
                'players.specialUses',
                'players.weapons',
                'players.weapons.weapon',
                'stage',
                'titleAfter',
                'titleBefore',
                'waves',
                'waves.event',
                'waves.water',
            ])
            ->orderBy(['id' => SORT_ASC]);
        $generator = static function () use ($query): Generator {
            $schema = Salmon2::csvArraySchema();
            $schema[0] = '# ' . $schema[0];
            yield $schema;
            unset($schema);

            foreach ($query->each(250) as $result) {
                yield $result->toCsvArray();
            }
        };

        return [
            'inputCharset' => 'UTF-8',
            'outputCharset' => 'UTF-8',
            'appendBOM' => true,
            'rows' => $generator(),
        ];
    }
}
