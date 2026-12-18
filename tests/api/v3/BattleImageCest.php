<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\api\v3;

use ApiTester;
use Codeception\Util\HttpCode;
use RuntimeException;
use app\components\validators\BattleImageValidator;
use app\models\Battle3;
use app\models\BattleImageGear3;
use app\models\BattleImageJudge3;
use app\models\BattleImageResult3;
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
 * The images of the battle API of v3 (/api/v3/battle)
 *
 * The tests write the images under tests/_output/web (see tests/config/web.php), which the database does not
 * roll back, so they remove the directory before and after each test.
 */
final class BattleImageCest
{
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

        $image = codecept_data_dir('api/v3/battle/image.png');
        $I->sendPost('/api/v3/battle', $this->payload(), [
            'image_judge' => $image,
            'image_result' => $image,
        ]);
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $battle = $this->findBattle($user);
        $judge = BattleImageJudge3::findOne(['battle_id' => $battle->id]);
        $result = BattleImageResult3::findOne(['battle_id' => $battle->id]);
        $I->assertNotNull($judge);
        $I->assertNotNull($result);
        $I->assertNull(BattleImageGear3::findOne(['battle_id' => $battle->id]));

        $images = $this->grabImages($I);
        $I->assertStringEndsWith('/' . $judge->filename, $images['judge']);
        $I->assertStringEndsWith('/' . $result->filename, $images['results']);
        $I->assertNull($images['gear']);

        $this->seeJpegFile($I, $judge->filename);
        $this->seeJpegFile($I, $result->filename);
    }

    public function savesImageOfMessagePack(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $I->haveHttpHeader('Content-Type', 'application/x-msgpack');
        $I->sendPost('/api/v3/battle', msgpack_pack([
            ...$this->payload(),
            'image_gear' => (string)file_get_contents(codecept_data_dir('api/v3/battle/image.png')),
        ]));
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $battle = $this->findBattle($user);
        $gear = BattleImageGear3::findOne(['battle_id' => $battle->id]);
        $I->assertNotNull($gear);

        $images = $this->grabImages($I);
        $I->assertStringEndsWith('/' . $gear->filename, $images['gear']);
        $I->assertNull($images['judge']);
        $I->assertNull($images['results']);

        $this->seeJpegFile($I, $gear->filename);
    }

    public function rejectsDataThatIsNotImage(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $file = $this->writeFile('not-image.png', 'This is not an image.');
        $I->sendPost('/api/v3/battle', $this->payload(), ['image_judge' => $file]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['image_judge' => 'string'], '$.error');
        $I->assertSame(0, $this->countBattles($user));
    }

    public function acceptsImageOfSizeLimit(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $I->sendPost('/api/v3/battle', $this->payload(), [
            'image_judge' => $this->writeImageOfSize('limit.png', BattleImageValidator::FILESIZE_LIMIT),
        ]);
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->assertNotNull(BattleImageJudge3::findOne(['battle_id' => $this->findBattle($user)->id]));
    }

    public function rejectsImageOverSizeLimit(ApiTester $I): void
    {
        $user = $I->haveUser();
        $I->amAuthenticatedAs($user);

        $I->sendPost('/api/v3/battle', $this->payload(), [
            'image_judge' => $this->writeImageOfSize('too-large.png', BattleImageValidator::FILESIZE_LIMIT + 1),
        ]);
        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseMatchesJsonType(['image_judge' => 'string'], '$.error');
        $I->assertSame(0, $this->countBattles($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $payload = Json::decode(
            (string)file_get_contents(codecept_data_dir('api/v3/battle/regular-nawabari.json')),
        );
        if (!is_array($payload)) {
            throw new RuntimeException('The payload is not an object');
        }

        return $payload;
    }

    /**
     * @return array{judge: string|null, results: string|null, gear: string|null}
     */
    private function grabImages(ApiTester $I): array
    {
        $I->seeResponseMatchesJsonType(
            [
                'judge' => 'string|null',
                'results' => 'string|null',
                'gear' => 'string|null',
            ],
            '$.images',
        );

        $images = $I->grabDataFromResponseByJsonPath('$.images')[0];
        return [
            'judge' => $images['judge'],
            'results' => $images['results'],
            'gear' => $images['gear'],
        ];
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
        $png = (string)file_get_contents(codecept_data_dir('api/v3/battle/image.png'));
        return $this->writeFile($name, $png . str_repeat("\0", $size - strlen($png)));
    }

    private function webroot(): string
    {
        return codecept_output_dir('web');
    }

    private function findBattle(User $user): Battle3
    {
        $battle = Battle3::findOne(['user_id' => $user->id, 'is_deleted' => false]);
        if ($battle === null) {
            throw new RuntimeException('The battle is not saved');
        }

        return $battle;
    }

    private function countBattles(User $user): int
    {
        return (int)Battle3::find()
            ->andWhere(['user_id' => $user->id, 'is_deleted' => false])
            ->count();
    }
}
