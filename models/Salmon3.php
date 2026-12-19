<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "salmon3".
 *
 * @property int $id
 * @property int $user_id
 * @property string $uuid
 * @property string $client_uuid
 * @property bool $is_big_run
 * @property int|null $stage_id
 * @property int|null $big_stage_id
 * @property-read numeric-string|null $danger_rate
 * @property-write float|string|null $danger_rate
 * @property int|null $clear_waves
 * @property int|null $fail_reason_id
 * @property int|null $king_smell
 * @property int|null $king_salmonid_id
 * @property bool|null $clear_extra
 * @property int|null $title_before_id
 * @property int|null $title_exp_before
 * @property int|null $title_after_id
 * @property int|null $title_exp_after
 * @property int|null $golden_eggs
 * @property int|null $power_eggs
 * @property int|null $gold_scale
 * @property int|null $silver_scale
 * @property int|null $bronze_scale
 * @property int|null $job_point
 * @property int|null $job_score
 * @property-read numeric-string|null $job_rate
 * @property-write float|string|null $job_rate
 * @property int|null $job_bonus
 * @property string|null $note
 * @property string|null $private_note
 * @property string|null $link_url
 * @property int|null $version_id
 * @property int|null $agent_id
 * @property bool $is_automated
 * @property-read string|null $start_at
 * @property-write string|ExpressionInterface|null $start_at
 * @property-read string|null $end_at
 * @property-write string|ExpressionInterface|null $end_at
 * @property int $period
 * @property int|null $schedule_id
 * @property bool $has_disconnect
 * @property bool $is_deleted
 * @property string $remote_addr
 * @property int $remote_port
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 * @property bool $is_private
 * @property bool $has_broken_data
 * @property string|null $scenario_code
 * @property bool $is_eggstra_work
 *
 * @property Agent|null $agent
 * @property BigrunMap3|null $bigStage
 * @property SalmonBoss3[] $bosses
 * @property SalmonFailReason2|null $failReason
 * @property SalmonKing3|null $kingSalmonid
 * @property SalmonAgentVariable3[] $salmonAgentVariable3s
 * @property SalmonBossAppearance3[] $salmonBossAppearance3s
 * @property SalmonExportJson3[] $salmonExportJson3s
 * @property SalmonPlayer3[] $salmonPlayer3s
 * @property SalmonWave3[] $salmonWave3s
 * @property SalmonSchedule3|null $schedule
 * @property SalmonMap3|null $stage
 * @property SalmonTitle3|null $titleAfter
 * @property SalmonTitle3|null $titleBefore
 * @property User $user
 * @property AgentVariable3[] $variables
 * @property SplatoonVersion3|null $version
 */
final class Salmon3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['stage_id', 'big_stage_id', 'danger_rate', 'clear_waves', 'fail_reason_id', 'king_smell', 'king_salmonid_id', 'clear_extra', 'title_before_id', 'title_exp_before', 'title_after_id', 'title_exp_after', 'golden_eggs', 'power_eggs', 'gold_scale', 'silver_scale', 'bronze_scale', 'job_point', 'job_score', 'job_rate', 'job_bonus', 'note', 'private_note', 'link_url', 'version_id', 'agent_id', 'start_at', 'end_at', 'schedule_id', 'scenario_code'], 'default', 'value' => null],
            [['has_disconnect', 'is_deleted', 'is_private', 'has_broken_data', 'is_eggstra_work'], 'default', 'value' => 0],
            [['user_id', 'uuid', 'client_uuid', 'is_big_run', 'is_automated', 'period', 'remote_addr', 'remote_port', 'created_at', 'updated_at'], 'required'],
            [['user_id', 'stage_id', 'big_stage_id', 'clear_waves', 'fail_reason_id', 'king_smell', 'king_salmonid_id', 'title_before_id', 'title_exp_before', 'title_after_id', 'title_exp_after', 'golden_eggs', 'power_eggs', 'gold_scale', 'silver_scale', 'bronze_scale', 'job_point', 'job_score', 'job_bonus', 'version_id', 'agent_id', 'period', 'schedule_id', 'remote_port'], 'default', 'value' => null],
            [['user_id', 'stage_id', 'big_stage_id', 'clear_waves', 'fail_reason_id', 'king_smell', 'king_salmonid_id', 'title_before_id', 'title_exp_before', 'title_after_id', 'title_exp_after', 'golden_eggs', 'power_eggs', 'gold_scale', 'silver_scale', 'bronze_scale', 'job_point', 'job_score', 'job_bonus', 'version_id', 'agent_id', 'period', 'schedule_id', 'remote_port'], 'integer'],
            [['uuid', 'client_uuid', 'note', 'private_note', 'link_url', 'remote_addr'], 'string'],
            [['is_big_run', 'clear_extra', 'is_automated', 'has_disconnect', 'is_deleted', 'is_private', 'has_broken_data', 'is_eggstra_work'], 'boolean'],
            [['danger_rate', 'job_rate'], 'number'],
            [['start_at', 'end_at', 'created_at', 'updated_at'], 'safe'],
            [['scenario_code'], 'string', 'max' => 16],
            [['uuid'], 'unique'],
            [['agent_id'], 'exist', 'skipOnError' => true, 'targetClass' => Agent::class, 'targetAttribute' => ['agent_id' => 'id']],
            [['big_stage_id'], 'exist', 'skipOnError' => true, 'targetClass' => BigrunMap3::class, 'targetAttribute' => ['big_stage_id' => 'id']],
            [['fail_reason_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonFailReason2::class, 'targetAttribute' => ['fail_reason_id' => 'id']],
            [['king_salmonid_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonKing3::class, 'targetAttribute' => ['king_salmonid_id' => 'id']],
            [['stage_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonMap3::class, 'targetAttribute' => ['stage_id' => 'id']],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonSchedule3::class, 'targetAttribute' => ['schedule_id' => 'id']],
            [['title_before_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonTitle3::class, 'targetAttribute' => ['title_before_id' => 'id']],
            [['title_after_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonTitle3::class, 'targetAttribute' => ['title_after_id' => 'id']],
            [['version_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersion3::class, 'targetAttribute' => ['version_id' => 'id']],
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
            'client_uuid' => 'Client Uuid',
            'is_big_run' => 'Is Big Run',
            'stage_id' => 'Stage ID',
            'big_stage_id' => 'Big Stage ID',
            'danger_rate' => 'Danger Rate',
            'clear_waves' => 'Clear Waves',
            'fail_reason_id' => 'Fail Reason ID',
            'king_smell' => 'King Smell',
            'king_salmonid_id' => 'King Salmonid ID',
            'clear_extra' => 'Clear Extra',
            'title_before_id' => 'Title Before ID',
            'title_exp_before' => 'Title Exp Before',
            'title_after_id' => 'Title After ID',
            'title_exp_after' => 'Title Exp After',
            'golden_eggs' => 'Golden Eggs',
            'power_eggs' => 'Power Eggs',
            'gold_scale' => 'Gold Scale',
            'silver_scale' => 'Silver Scale',
            'bronze_scale' => 'Bronze Scale',
            'job_point' => 'Job Point',
            'job_score' => 'Job Score',
            'job_rate' => 'Job Rate',
            'job_bonus' => 'Job Bonus',
            'note' => 'Note',
            'private_note' => 'Private Note',
            'link_url' => 'Link Url',
            'version_id' => 'Version ID',
            'agent_id' => 'Agent ID',
            'is_automated' => 'Is Automated',
            'start_at' => 'Start At',
            'end_at' => 'End At',
            'period' => 'Period',
            'schedule_id' => 'Schedule ID',
            'has_disconnect' => 'Has Disconnect',
            'is_deleted' => 'Is Deleted',
            'remote_addr' => 'Remote Addr',
            'remote_port' => 'Remote Port',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'is_private' => 'Is Private',
            'has_broken_data' => 'Has Broken Data',
            'scenario_code' => 'Scenario Code',
            'is_eggstra_work' => 'Is Eggstra Work',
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
     * @return ActiveQuery<BigrunMap3>
     */
    public function getBigStage(): ActiveQuery
    {
        return $this->hasOne(BigrunMap3::class, ['id' => 'big_stage_id']);
    }

    /**
     * @return ActiveQuery<SalmonBoss3>
     */
    public function getBosses(): ActiveQuery
    {
        return $this->hasMany(SalmonBoss3::class, ['id' => 'boss_id'])->viaTable('salmon_boss_appearance3', ['salmon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonFailReason2>
     */
    public function getFailReason(): ActiveQuery
    {
        return $this->hasOne(SalmonFailReason2::class, ['id' => 'fail_reason_id']);
    }

    /**
     * @return ActiveQuery<SalmonKing3>
     */
    public function getKingSalmonid(): ActiveQuery
    {
        return $this->hasOne(SalmonKing3::class, ['id' => 'king_salmonid_id']);
    }

    /**
     * @return ActiveQuery<SalmonAgentVariable3>
     */
    public function getSalmonAgentVariable3s(): ActiveQuery
    {
        return $this->hasMany(SalmonAgentVariable3::class, ['salmon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonBossAppearance3>
     */
    public function getSalmonBossAppearance3s(): ActiveQuery
    {
        return $this->hasMany(SalmonBossAppearance3::class, ['salmon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonExportJson3>
     */
    public function getSalmonExportJson3s(): ActiveQuery
    {
        return $this->hasMany(SalmonExportJson3::class, ['last_battle_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayer3>
     */
    public function getSalmonPlayer3s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayer3::class, ['salmon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonWave3>
     */
    public function getSalmonWave3s(): ActiveQuery
    {
        return $this->hasMany(SalmonWave3::class, ['salmon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonSchedule3>
     */
    public function getSchedule(): ActiveQuery
    {
        return $this->hasOne(SalmonSchedule3::class, ['id' => 'schedule_id']);
    }

    /**
     * @return ActiveQuery<SalmonMap3>
     */
    public function getStage(): ActiveQuery
    {
        return $this->hasOne(SalmonMap3::class, ['id' => 'stage_id']);
    }

    /**
     * @return ActiveQuery<SalmonTitle3>
     */
    public function getTitleAfter(): ActiveQuery
    {
        return $this->hasOne(SalmonTitle3::class, ['id' => 'title_after_id']);
    }

    /**
     * @return ActiveQuery<SalmonTitle3>
     */
    public function getTitleBefore(): ActiveQuery
    {
        return $this->hasOne(SalmonTitle3::class, ['id' => 'title_before_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return ActiveQuery<AgentVariable3>
     */
    public function getVariables(): ActiveQuery
    {
        return $this->hasMany(AgentVariable3::class, ['id' => 'variable_id'])->viaTable('salmon_agent_variable3', ['salmon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersion3>
     */
    public function getVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion3::class, ['id' => 'version_id']);
    }
}
