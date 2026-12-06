<?php

declare(strict_types=1);

namespace tests\validators;

use Codeception\Test\Unit;
use app\components\validators\NotArrayValidator;
use stdClass;
use yii\base\DynamicModel;

use function var_export;

final class NotArrayValidatorTest extends Unit
{
    private function validate(mixed $value): DynamicModel
    {
        $model = new DynamicModel();
        $model->defineAttribute('value', $value);
        $model->addRule(['value'], NotArrayValidator::class);
        $model->validate();
        return $model;
    }

    public function testScalarAndNullArePassed(): void
    {
        foreach ([null, '', 'abc', 0, 1.5, true, false] as $value) {
            $this->assertFalse($this->validate($value)->hasErrors(), var_export($value, true));
        }
    }

    public function testObjectIsPassed(): void
    {
        // e.g. UploadedFile
        $this->assertFalse($this->validate(new stdClass())->hasErrors());
    }

    public function testArrayIsAnErrorEvenIfEmpty(): void
    {
        $this->assertSame(['Value must not be an array.'], $this->validate([])->getErrors('value'));
        $this->assertTrue($this->validate(['x'])->hasErrors());
        $this->assertTrue($this->validate(['a' => 'b'])->hasErrors());
    }
}
