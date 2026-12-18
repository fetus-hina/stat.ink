<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v2\salmon;

use Override;
use app\components\helpers\TypeHelper;
use app\models\Salmon2;
use app\models\SalmonMap2;
use app\models\User;
use yii\base\Model;
use yii\base\NotSupportedException;
use yii\db\ActiveQuery;
use yii\helpers\Json;

use const SORT_ASC;
use const SORT_DESC;

final class IndexFilterForm extends Model
{
    /**
     * @var string|array<mixed>|null
     */
    public mixed $screen_name = null;
    /**
     * @var string|array<mixed>|null
     */
    public mixed $only = null;
    /**
     * @var string|array<mixed>|null
     */
    public mixed $stage = null;
    /**
     * @var string|array<mixed>|null
     */
    public mixed $newer_than = null;
    /**
     * @var string|array<mixed>|null
     */
    public mixed $older_than = null;
    /**
     * @var string|array<mixed>|null
     */
    public mixed $order = null;
    /**
     * @var string|array<mixed>|null
     */
    public mixed $count = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['screen_name'], 'required',
                'when' => static fn (self $model): bool => ($model->only === 'splatnet_number') ||
                        ($model->order === 'splatnet_asc') ||
                        ($model->order === 'splatnet_desc'),
            ],
            [['screen_name'], 'string'],
            [['screen_name'], 'exist', 'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['screen_name' => 'screen_name'],
            ],
            [['only'], 'string'],
            [['only'], 'in',
                'range' => [
                    'splatnet_number',
                ],
            ],
            [['stage'], 'string'],
            [['stage'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonMap2::class,
                'targetAttribute' => ['stage' => 'key'],
            ],
            [['newer_than', 'older_than'], 'integer', 'min' => 1],
            [['order'], 'string'],
            [['order'], 'in',
                'range' => [
                    'asc',
                    'desc',
                    'splatnet_asc',
                    'splatnet_desc',
                ],
            ],
            [['count'], 'integer',
                'min' => 1,
                'max' => 50,
                'when' => static fn (self $model): bool => $model->only !== 'splatnet_number',
            ],
            [['count'], 'integer',
                'min' => 1,
                'max' => 1000,
                'when' => static fn (self $model): bool => $model->only === 'splatnet_number',
            ],
        ];
    }

    public function find(): ?ActiveQuery
    {
        if (!$this->validate()) {
            return null;
        }

        $query = Salmon2::find()
            ->orderBy(['id' => SORT_DESC])
            ->with([
                'agent',
                'bossAppearances',
                'failReason',
                'players',
                'stage',
                'titleAfter',
                'titleBefore',
                'user',
                'waves',
            ]);

        return $this->decorateQuery($query);
    }

    protected function decorateQuery(ActiveQuery $query): ActiveQuery
    {
        $this->decorateQueryByUser($query);
        $this->decorateQueryByOnly($query);
        $this->decorateQueryByStage($query);
        $this->decorateQueryByIdRange($query);
        $this->decorateQueryByOrder($query);
        $this->decorateQueryByCount($query);

        return $query;
    }

    // decorateQueryByBlabla
    protected function decorateQueryByUser(ActiveQuery $query): void
    {
        if (TypeHelper::isBlank($this->screen_name)) {
            return;
        }

        $user = User::findOne(['screen_name' => $this->screen_name]);
        if ($user !== null) {
            $query->andWhere(['user_id' => $user->id]);
        } else {
            $query->andWhere('0 = 1');
        }
    }

    protected function decorateQueryByOnly(ActiveQuery $query): void
    {
        if (TypeHelper::isBlank($this->only)) {
            return;
        }

        if ($this->only !== 'splatnet_number') {
            throw new NotSupportedException('BUG: unknown "only" value: ' . Json::encode($this->only));
        }

        $query->andWhere(['not', ['splatnet_number' => null]]);
        $query->orderBy(['splatnet_number' => SORT_DESC]);
    }

    protected function decorateQueryByStage(ActiveQuery $query): void
    {
        if (TypeHelper::isBlank($this->stage)) {
            return;
        }

        if (($stage = SalmonMap2::findOne(['key' => $this->stage])) !== null) {
            $query->andWhere(['stage_id' => $stage->id]);
        } else {
            $query->andWhere('0 = 1');
        }
    }

    protected function decorateQueryByIdRange(ActiveQuery $query): void
    {
        if ($this->newer_than > 0) {
            $query->andWhere(['>', 'id', $this->newer_than]);
        }

        if ($this->older_than > 0) {
            $query->andWhere(['<', 'id', $this->older_than]);
        }
    }

    protected function decorateQueryByOrder(ActiveQuery $query): void
    {
        switch ($this->order) {
            case 'asc':
            case 'desc':
                $query->orderBy([
                    'id' => $this->order === 'desc' ? SORT_DESC : SORT_ASC,
                ]);
                break;

            case 'splatnet_asc':
            case 'splatnet_desc':
                $query->orderBy([
                    'splatnet_number' => $this->order === 'splatnet_desc' ? SORT_DESC : SORT_ASC,
                ]);
                break;

            default:
                break;
        }
    }

    protected function decorateQueryByCount(ActiveQuery $query): void
    {
        $count = (int)$this->count > 0 ? (int)$this->count : 50;
        $query->limit($count);
    }
}
