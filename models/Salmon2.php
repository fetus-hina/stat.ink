<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\TimestampBehavior;
use app\models\traits\RoughCountTrait;
use app\models\traits\Salmon2JsonTrait;
use app\models\traits\Salmon2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "salmon2".
 *
 * @property int $id
 * @property int $user_id
 * @property string $uuid
 * @property int|null $splatnet_number
 * @property int|null $stage_id
 * @property int|null $clear_waves
 * @property int|null $fail_reason_id
 * @property int|null $title_before_id
 * @property int|null $title_before_exp
 * @property int|null $title_after_id
 * @property int|null $title_after_exp
 * @property-read numeric-string|null $danger_rate
 * @property-write float|string|null $danger_rate
 * @property int|null $shift_period
 * @property-read string|null $start_at
 * @property-write string|ExpressionInterface|null $start_at
 * @property-read string|null $end_at
 * @property-write string|ExpressionInterface|null $end_at
 * @property string|null $note
 * @property string|null $private_note
 * @property string|null $link_url
 * @property bool|null $is_automated
 * @property int|null $agent_id
 * @property string|null $remote_addr
 * @property int|null $remote_port
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property Agent|null $agent
 * @property SalmonBoss2[] $bosses
 * @property SalmonFailReason2|null $failReason
 * @property SalmonBossAppearance2[] $salmonBossAppearance2s
 * @property SalmonPlayer2[] $salmonPlayer2s
 * @property SalmonWave2[] $salmonWave2s
 * @property SalmonMap2|null $stage
 * @property SalmonTitle2|null $titleAfter
 * @property SalmonTitle2|null $titleBefore
 * @property User $user
 */
final class Salmon2 extends ActiveRecord
{
    use RoughCountTrait;
    use Salmon2JsonTrait;
    use Salmon2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon2';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet_number', 'stage_id', 'clear_waves', 'fail_reason_id', 'title_before_id', 'title_before_exp', 'title_after_id', 'title_after_exp', 'danger_rate', 'shift_period', 'start_at', 'end_at', 'note', 'private_note', 'link_url', 'is_automated', 'agent_id', 'remote_addr', 'remote_port'], 'default', 'value' => null],
            [['user_id', 'uuid'], 'required'],
            [['user_id', 'splatnet_number', 'stage_id', 'clear_waves', 'fail_reason_id', 'title_before_id', 'title_before_exp', 'title_after_id', 'title_after_exp', 'shift_period', 'agent_id', 'remote_port'], 'default', 'value' => null],
            [['user_id', 'splatnet_number', 'stage_id', 'clear_waves', 'fail_reason_id', 'title_before_id', 'title_before_exp', 'title_after_id', 'title_after_exp', 'shift_period', 'agent_id', 'remote_port'], 'integer'],
            [['uuid', 'note', 'private_note', 'link_url', 'remote_addr'], 'string'],
            [['danger_rate'], 'number'],
            [['start_at', 'end_at', 'created_at', 'updated_at'], 'safe'],
            [['is_automated'], 'boolean'],
            [['agent_id'], 'exist', 'skipOnError' => true, 'targetClass' => Agent::class, 'targetAttribute' => ['agent_id' => 'id']],
            [['fail_reason_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonFailReason2::class, 'targetAttribute' => ['fail_reason_id' => 'id']],
            [['stage_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonMap2::class, 'targetAttribute' => ['stage_id' => 'id']],
            [['title_before_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonTitle2::class, 'targetAttribute' => ['title_before_id' => 'id']],
            [['title_after_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonTitle2::class, 'targetAttribute' => ['title_after_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'uuid' => 'Uuid',
            'splatnet_number' => 'Splatnet Number',
            'stage_id' => 'Stage ID',
            'clear_waves' => 'Clear Waves',
            'fail_reason_id' => 'Fail Reason ID',
            'title_before_id' => 'Title Before ID',
            'title_before_exp' => 'Title Before Exp',
            'title_after_id' => 'Title After ID',
            'title_after_exp' => 'Title After Exp',
            'danger_rate' => 'Danger Rate',
            'shift_period' => 'Shift Period',
            'start_at' => 'Start At',
            'end_at' => 'End At',
            'note' => 'Note',
            'private_note' => 'Private Note',
            'link_url' => 'Link Url',
            'is_automated' => 'Is Automated',
            'agent_id' => 'Agent ID',
            'remote_addr' => 'Remote Addr',
            'remote_port' => 'Remote Port',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            ...$this->translatedLabels(),
        ];
    }

    /**
     * @return ActiveQuery<Agent>
     */
    public function getAgent(): ActiveQuery
    {
        return $this->hasOne(Agent::class, ['id' => 'agent_id']);
    }

    /**
     * @return ActiveQuery<SalmonBoss2>
     */
    public function getBosses(): ActiveQuery
    {
        return $this->hasMany(SalmonBoss2::class, ['id' => 'boss_id'])->viaTable('salmon_boss_appearance2', ['salmon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonFailReason2>
     */
    public function getFailReason(): ActiveQuery
    {
        return $this->hasOne(SalmonFailReason2::class, ['id' => 'fail_reason_id']);
    }

    /**
     * @return ActiveQuery<SalmonBossAppearance2>
     */
    public function getSalmonBossAppearance2s(): ActiveQuery
    {
        return $this->hasMany(SalmonBossAppearance2::class, ['salmon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayer2>
     */
    public function getSalmonPlayer2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayer2::class, ['work_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonWave2>
     */
    public function getSalmonWave2s(): ActiveQuery
    {
        return $this->hasMany(SalmonWave2::class, ['salmon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonMap2>
     */
    public function getStage(): ActiveQuery
    {
        return $this->hasOne(SalmonMap2::class, ['id' => 'stage_id']);
    }

    /**
     * @return ActiveQuery<SalmonTitle2>
     */
    public function getTitleAfter(): ActiveQuery
    {
        return $this->hasOne(SalmonTitle2::class, ['id' => 'title_after_id']);
    }

    /**
     * @return ActiveQuery<SalmonTitle2>
     */
    public function getTitleBefore(): ActiveQuery
    {
        return $this->hasOne(SalmonTitle2::class, ['id' => 'title_before_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    #[Override]
    public static function find(): Salmon2Query
    {
        return new Salmon2Query(self::class);
    }
}
