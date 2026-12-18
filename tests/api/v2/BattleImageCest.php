<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\api\v2;

use ApiTester;
use Codeception\Util\HttpCode;
use RuntimeException;
use app\models\Battle2;
use app\models\BattleImage2;
use app\models\BattleImageType;
use app\models\User;
use yii\helpers\FileHelper;
use yii\helpers\Json;

use function codecept_data_dir;
use function codecept_output_dir;
use function file_get_contents;
use function file_put_contents;
use function getimagesize;
use function is_array;
use function is_file;
use function msgpack_pack;
use function str_repeat;
use function strlen;

/**
 * The images of the battle API of v2 (/api/v2/battle), which IkaLog posts
 *
 * The tests write the images under tests/_output/web (see tests/config/web.php), which the database does not
 * roll back, so they remove the directory before and after each test.
 */
final class BattleImageCest
{
    // maxSize of the "file" validator of models/api/v2/PostBattleForm.php. The validator takes the smaller of it
    // and upload_max_filesize of php.ini, which "make test" sets above it
    private const int FILESIZE_LIMIT = 3 * 1024 * 1024;

    public function _before(): void
    {
        FileHelper::removeDirectory($this->webroot());
    }

    public function _after(): void
    {
        FileHelper::removeDirectory($this->webroot());
    }

    public function savesImagesOfMultipart(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $image = codecept_data_dir('api/battle-image.png');
        $I->sendPost('/api/v2/battle', $this->payload(), [
            'image_judge' => $image,
            'image_result' => $image,
        ]);
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $battle = $this->findBattle($user);
        $judge = $this->findImage($battle, BattleImageType::ID_JUDGE);
        $result = $this->findImage($battle, BattleImageType::ID_RESULT);
        $I->assertNotNull($judge);
        $I->assertNotNull($result);
        $I->assertNull($this->findImage($battle, BattleImageType::ID_GEAR));

        $images = $this->grabImages($I, $battle);
        $I->assertStringEndsWith('/' . $judge->filename, (string)$images['image_judge']);
        $I->assertStringEndsWith('/' . $result->filename, (string)$images['image_result']);
        $I->assertNull($images['image_gear']);

        $this->seeJpegFile($I, $judge->filename);
        $this->seeJpegFile($I, $result->filename);
    }

    public function savesImageOfMessagePack(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $I->haveHttpHeader('Content-Type', 'application/x-msgpack');
        $I->sendPost('/api/v2/battle', msgpack_pack([
            ...$this->payload(),
            'image_gear' => (string)file_get_contents(codecept_data_dir('api/battle-image.png')),
        ]));
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $battle = $this->findBattle($user);
        $gear = $this->findImage($battle, BattleImageType::ID_GEAR);
        $I->assertNotNull($gear);

        $images = $this->grabImages($I, $battle);
        $I->assertStringEndsWith('/' . $gear->filename, (string)$images['image_gear']);
        $I->assertNull($images['image_judge']);
        $I->assertNull($images['image_result']);

        $this->seeJpegFile($I, $gear->filename);
    }

    public function rejectsDataThatIsNotImage(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $file = $this->writeFile('not-image.png', 'This is not an image.');
        $I->sendPost('/api/v2/battle', $this->payload(), ['image_judge' => $file]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['image_judge' => 'array'], '$.error');
        $I->assertSame(0, $this->countBattles($user));
    }

    public function acceptsImageOfSizeLimit(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $I->sendPost('/api/v2/battle', $this->payload(), [
            'image_judge' => $this->writeImageOfSize('limit.png', self::FILESIZE_LIMIT),
        ]);
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->assertNotNull($this->findImage($this->findBattle($user), BattleImageType::ID_JUDGE));
    }

    public function rejectsImageOverSizeLimit(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $I->sendPost('/api/v2/battle', $this->payload(), [
            'image_judge' => $this->writeImageOfSize('too-large.png', self::FILESIZE_LIMIT + 1),
        ]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['image_judge' => 'array'], '$.error');
        $I->assertSame(0, $this->countBattles($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $payload = Json::decode(
            (string)file_get_contents(codecept_data_dir('api/v2/battle/gachi-area.json')),
        );
        if (!is_array($payload)) {
            throw new RuntimeException('The payload is not an object');
        }

        return $payload;
    }

    /**
     * The battle API of v2 returns no body when it creates a battle, so read the battle
     *
     * @return array{image_judge: string|null, image_result: string|null, image_gear: string|null}
     */
    private function grabImages(ApiTester $I, Battle2 $battle): array
    {
        $I->sendGet("/api/v2/battle/{$battle->id}");
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseMatchesJsonType([
            'image_judge' => 'string|null',
            'image_result' => 'string|null',
            'image_gear' => 'string|null',
        ]);

        return [
            'image_judge' => $I->grabDataFromResponseByJsonPath('$.image_judge')[0],
            'image_result' => $I->grabDataFromResponseByJsonPath('$.image_result')[0],
            'image_gear' => $I->grabDataFromResponseByJsonPath('$.image_gear')[0],
        ];
    }

    private function findImage(Battle2 $battle, int $typeId): ?BattleImage2
    {
        return BattleImage2::findOne(['battle_id' => $battle->id, 'type_id' => $typeId]);
    }

    private function seeJpegFile(ApiTester $I, string $filename): void
    {
        $path = $this->webroot() . '/images/' . $filename;
        $I->assertTrue(is_file($path), "{$path} is not written");
        $I->assertSame('image/jpeg', getimagesize($path)['mime'] ?? null);
    }

    private function writeFile(string $name, string $content): string
    {
        $path = $this->webroot() . '/upload/' . $name;
        FileHelper::createDirectory($this->webroot() . '/upload');
        file_put_contents($path, $content);
        return $path;
    }

    /**
     * A valid image, padded after its end to the size
     */
    private function writeImageOfSize(string $name, int $size): string
    {
        $png = (string)file_get_contents(codecept_data_dir('api/battle-image.png'));
        return $this->writeFile($name, $png . str_repeat("\0", $size - strlen($png)));
    }

    private function webroot(): string
    {
        return codecept_output_dir('web');
    }

    private function findBattle(User $user): Battle2
    {
        $battle = Battle2::findOne(['user_id' => $user->id]);
        if ($battle === null) {
            throw new RuntimeException('The battle is not saved');
        }

        return $battle;
    }

    private function countBattles(User $user): int
    {
        return (int)Battle2::find()
            ->andWhere(['user_id' => $user->id])
            ->count();
    }
}
