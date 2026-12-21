<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Validator;

use Atlas\Container\DIContainer;
use Atlas\tests\Support\Container\ResetsContainerSingleton;
use Atlas\Validator\Exception\ValidationException;
use Atlas\Validator\Exception\ValidatorNotSupportedException;
use Atlas\Validator\Validator;
use Codeception\PHPUnit\TestCase;

final class ValidatorTest extends TestCase
{
    use ResetsContainerSingleton;

    protected function setUp(): void
    {
        $this->resetContainer();
    }

    protected function tearDown(): void
    {
        $this->resetContainer();
    }

    public function testAcceptsValueForPipeSeparatedStringRules(): void
    {
        $validator = new Validator(DIContainer::create());
        $validator->validate('user@example.com', 'required|email');

        self::assertTrue(true);
    }

    public function testRejectsValueBySecondPipeSeparatedRule(): void
    {
        $validator = new Validator(DIContainer::create());
        $this->expectException(ValidationException::class);

        $validator->validate('not-an-email', 'required|email');
    }

    public function testTrimsSpacesAroundPipeSeparatedRules(): void
    {
        $validator = new Validator(DIContainer::create());
        $validator->validate('user@example.com', ' required | email ');

        self::assertTrue(true);
    }

    public function testUnknownRuleInPipeSeparatedStringThrows(): void
    {
        $validator = new Validator(DIContainer::create());
        $this->expectException(ValidatorNotSupportedException::class);

        $validator->validate('user@example.com', 'required|unknown');
    }
}
