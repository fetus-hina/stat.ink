<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use DateTimeImmutable;
use DateTimeInterface;
use LogicException;
use Override;
use RuntimeException;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\ShellCommand;
use app\components\helpers\TypeHelper;
use app\models\Battle;
use app\models\User;
use yii\base\InlineAction;
use yii\console\Controller;
use yii\db\Query;
use yii\helpers\FileHelper;
use yii\helpers\Json;

use function clearstatcache;
use function count;
use function dirname;
use function escapeshellarg;
use function fclose;
use function fgets;
use function file_exists;
use function file_get_contents;
use function filemtime;
use function filesize;
use function flock;
use function fopen;
use function fseek;
use function ftruncate;
use function fwrite;
use function gzencode;
use function is_bool;
use function memory_get_usage;
use function number_format;
use function passthru;
use function printf;
use function random_int;
use function rtrim;
use function sprintf;
use function strlen;
use function touch;
use function unlink;

use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const LOCK_EX;
use const LOCK_NB;
use const LOCK_UN;
use const SEEK_END;
use const SEEK_SET;

/**
 * @property-read string $jsonPath
 */
final class UserJsonController extends Controller
{
    #[Override]
    public $defaultAction = 'auto-update';

    /**
     * @var string JSONの保存先のパス (未指定か空なら runtime/user-json)
     */
    public string $basePath = '';

    /**
     * @var int|string|bool|null 対象にするユーザのID (値のない --userId は true になる)
     */
    public int|string|bool|null $userId = null;

    /**
     * @var string|bool|null 対象にするユーザのscreen name (値のない --screenName は true になる)
     */
    public string|bool|null $screenName = null;

    #[Override]
    public function init(): void
    {
        parent::init();
        Yii::setAlias('@web', rtrim(Yii::$app->urlManager->baseUrl, '/'));
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // The options are set after init(), before beforeAction()
        if ($this->basePath === '') {
            $this->basePath = Yii::getAlias('@app/runtime/user-json');
        }

        return true;
    }

    #[Override]
    public function options($actionId): array
    {
        $ret = parent::options($actionId);
        if ($actionId === 'update') {
            $ret[] = 'userId';
            $ret[] = 'screenName';
            $ret[] = 'basePath';
        } elseif ($actionId === 'auto-update') {
            $ret[] = 'basePath';
        }
        return $ret;
    }

    /**
     * @return array<mixed>
     */
    #[Override]
    public function getActionOptionsHelp($action): array
    {
        if ($action instanceof InlineAction) {
            return parent::getActionOptionsHelp($action);
        }

        return [];
    }

    public function actionAutoUpdate(): ?int
    {
        $lockPath = $this->basePath . '/.auto-update';
        if (!file_exists(dirname($lockPath))) {
            FileHelper::createDirectory(dirname($lockPath));
        }
        if (($lock = fopen($lockPath, 'c+')) === false) {
            echo "Could not open lock file: $lockPath\n";
            return 1;
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            echo "Could not get file lock. Another process running?\n";
            return 1;
        }
        $lastExec = (int)fgets($lock);

        $query = new Query()
            ->select([
                'user_id',
                'last_updated' => 'MAX({{battle}}.[[at]])',
            ])
            ->from('battle')
            ->where([
                '>=',
                '{{battle}}.[[at]]',
                DateTimeHelper::fromTimestamp($lastExec)->format(DateTimeInterface::ATOM),
            ])
            ->groupBy('{{battle}}.[[user_id]]')
            ->orderBy('MAX({{battle}}.[[at]]), {{battle}}.[[user_id]]');
        echo $query->createCommand()->rawSql . "\n";

        foreach ($query->each() as $row) {
            $row = TypeHelper::array($row);
            $userId = TypeHelper::int($row['user_id']);
            $jsonPath = $this->basePath . '/' . $userId . '.json.gz';
            $lastUpdated = new DateTimeImmutable(TypeHelper::string($row['last_updated']));
            if (!file_exists($jsonPath) || filemtime($jsonPath) < $lastUpdated->getTimestamp()) {
                $cmdline = sprintf(
                    '/usr/bin/env %s user-json/update --userId=%s --basePath=%s',
                    escapeshellarg(dirname(__DIR__) . '/yii'),
                    escapeshellarg((string)$userId),
                    escapeshellarg($this->basePath),
                );
                passthru($cmdline);
            } else {
                echo "Skip {$userId}\n";
            }
            clearstatcache(true, $jsonPath);
        }

        fseek($lock, 0, SEEK_SET);
        $content = DateTimeHelper::requestTime() . "\n";
        fwrite($lock, $content);
        ftruncate($lock, strlen($content));
        flock($lock, LOCK_UN);
        fclose($lock);

        return null;
    }

    public function actionUpdate(): ?int
    {
        if ($this->findUser() === null) {
            $this->stderr("ユーザが見つかりません (userId か screenName のどちらかは必須です)\n");
            return 1;
        }

        $lastId = $this->getLastSavedBattleId();
        $count = 0;
        while (true) {
            printf("<Memory: %s>\n", number_format(memory_get_usage(true)));
            if (($list = $this->getNextBattles($lastId)) === []) {
                break;
            }
            echo "Converting...\n";
            foreach ($list as $battle) {
                $this->appendJson(
                    Json::encode($battle->toJsonArray(['user']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    new DateTimeImmutable($battle->at)->getTimestamp(),
                );
                $lastId = (string)$battle->id;
                ++$count;
            }
        }
        if ($count !== 0 && random_int(0, 29) === 0) {
            $this->recompress();
        }

        return null;
    }

    public function getJsonPath(): string
    {
        $user = $this->findUser() ?? throw new LogicException('The user is not found');
        return $this->basePath . '/' . $user->id . '.json.gz';
    }

    protected User|false|null $user = false;

    protected function findUser(): ?User
    {
        if ($this->user === false) {
            $where = ['and'];
            // An option without a value is true, which names no user
            if (!is_bool($this->userId) && !TypeHelper::isBlank($this->userId)) {
                $where[] = ['{{user}}.[[id]]' => $this->userId];
            }
            if (!is_bool($this->screenName) && !TypeHelper::isBlank($this->screenName)) {
                $where[] = ['{{user}}.[[screen_name]]' => $this->screenName];
            }
            if (count($where) === 1) {
                $where[] = '0 = 1';
            }
            $this->user = User::find()->andWhere($where)->limit(1)->one();
        }
        return $this->user;
    }

    public function getLastSavedBattleId(): string
    {
        $jsonPath = $this->jsonPath;
        if (!file_exists($jsonPath)) {
            return '0';
        }
        $user = $this->findUser() ?? throw new LogicException('The user is not found');
        $last = Battle::find()
            ->andWhere(['and',
                ['{{battle}}.[[user_id]]' => $user->id],
                [
                    '<=',
                    '{{battle}}.[[at]]',
                    DateTimeHelper::fromTimestamp(TypeHelper::int(filemtime($jsonPath)))
                        ->format(DateTimeInterface::ATOM),
                ],
            ])
            ->orderBy('{{battle}}.[[id]] DESC')
            ->limit(1)
            ->one();
        return (string)($last->id ?? 0);
    }

    /**
     * @return Battle[]
     */
    protected function getNextBattles(string $lastBattleId): array
    {
        $user = $this->findUser() ?? throw new LogicException('The user is not found');
        $query = Battle::find()
            ->innerJoinWith('user')
            ->with([
                'agent',
                'agentGameVersion',
                'battleDeathReasons',
                'battleDeathReasons.reason',
                'battleDeathReasons.reason.type',
                'battleEvents',
                'battleImageGear',
                'battleImageJudge',
                'battleImageResult',
                'sortedBattlePlayers',
                'sortedBattlePlayers.rank',
                'sortedBattlePlayers.weapon',
                'bonus',
                'env',
                'festTitle',
                'festTitle.festTitleGenders',
                'festTitleAfter',
                'festTitleAfter.festTitleGenders',
                'gender',
                'lobby',
                'map',
                'rank',
                'rank.group',
                'rankAfter',
                'rankAfter.group',
                'rule',
                'rule.mode',
                'splatoonVersion',
                'user.env',
                'user.userStat',
                'weapon',
                'weapon.special',
                'weapon.subweapon',
                'weapon.type',
            ])
            ->andWhere(['and',
                ['{{battle}}.[[user_id]]' => $user->id],
                ['>', '{{battle}}.[[id]]', $lastBattleId],
            ])
            ->orderBy('{{battle}}.[[id]] ASC')
            ->limit(10);
        foreach (['headgear', 'clothing', 'shoes'] as $gearKey) {
            $query->with([
                "{$gearKey}",
                "{$gearKey}.primaryAbility",
                "{$gearKey}.gear",
                "{$gearKey}.gear.brand",
                "{$gearKey}.gear.brand.strength",
                "{$gearKey}.gear.brand.weakness",
                "{$gearKey}.secondaries",
                "{$gearKey}.secondaries.ability",
                "{$gearKey}.secondaries.ability",
            ]);
        }
        echo $query->createCommand()->rawSql . "\n";
        return $query->all();
    }

    protected function appendJson(string $text, int $mtime): void
    {
        $path = $this->jsonPath;
        if (!file_exists($path)) {
            if (!file_exists(dirname($path))) {
                FileHelper::createDirectory(dirname($path));
            }
        }

        // phpcs:ignore Generic.PHP.NoSilencedErrors -- a file that cannot be opened warns; the result tells it
        if (($fh = @fopen($path, 'cb')) === false) {
            throw new RuntimeException('Could not open file in "c" mode: ' . $path);
        }
        flock($fh, LOCK_EX);
        fseek($fh, 0, SEEK_END);
        fwrite($fh, TypeHelper::string(gzencode($text . "\n", 3)));
        flock($fh, LOCK_UN);
        fclose($fh);
        touch($path, $mtime);
    }

    protected function recompress(): void
    {
        $mainPath = $this->jsonPath;
        $tmpPath = $mainPath . '.tmp';
        if (!file_exists($mainPath)) {
            throw new RuntimeException('File does not exist: ' . $mainPath);
        }
        if (file_exists($tmpPath)) {
            unlink($tmpPath);
        }

        // 書き換えを防ぐためにロックする
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- a file that cannot be opened warns; the result tells it
        if (($fh = @fopen($mainPath, 'r+')) === false) {
            throw new RuntimeException('Could not open file in "r+" mode: ' . $mainPath);
        }
        flock($fh, LOCK_EX);
        $mtime = TypeHelper::int(filemtime($mainPath));

        // 再圧縮処理
        // The status of a pipeline is that of its last command, so test the file first: a broken file would be
        // recompressed up to the broken part, and overwrite the main file
        echo "Recompressing...\n";
        $cmdline = sprintf(
            '/usr/bin/gzip -t %1$s && /usr/bin/zcat %1$s | /usr/bin/gzip -9c > %2$s',
            escapeshellarg($mainPath),
            escapeshellarg($tmpPath),
        );
        if (!ShellCommand::run($cmdline)->isSuccessful()) {
            if (file_exists($tmpPath)) {
                unlink($tmpPath);
            }
            flock($fh, LOCK_UN);
            fclose($fh);
            throw new RuntimeException('Could not recompress file');
        }
        echo "Recomressed.\n";
        echo '  Before: ' . number_format(TypeHelper::int(filesize($mainPath))) . "\n";
        echo '  After:  ' . number_format(TypeHelper::int(filesize($tmpPath))) . "\n";

        if (filesize($mainPath) > filesize($tmpPath)) {
            echo "Writing...\n";
            fseek($fh, 0, SEEK_SET);
            $content = TypeHelper::string(file_get_contents($tmpPath));
            fwrite($fh, $content);
            ftruncate($fh, strlen($content));
        }

        flock($fh, LOCK_UN);
        fclose($fh);
        touch($mainPath, $mtime);

        unlink($tmpPath);
    }
}
