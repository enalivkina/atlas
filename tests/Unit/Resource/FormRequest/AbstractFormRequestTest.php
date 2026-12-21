<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Resource\FormRequest;

use Atlas\Container\DIContainer;
use Atlas\Resource\FormRequest\FormRequest;
use Atlas\Resource\Query\Operator;
use Atlas\tests\Support\Container\ResetsContainerSingleton;
use Atlas\Validator\Contract\ValidatorInterface;
use Atlas\Validator\Validator;
use Codeception\PHPUnit\TestCase;

final class AbstractFormRequestTest extends TestCase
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

    public function testSkipEmptyValuesStillValidatesRequiredRule(): void
    {
        $form = $this->createForm();
        $form->setSkipEmptyValues();
        $form->addRule(['name'], 'required|email');
        $form->setValue('name', '');

        $form->validate();

        self::assertTrue($form->hasErrors());
        self::assertArrayHasKey('name', $form->getErrors());
    }

    public function testSkipEmptyValuesSkipsOptionalEmptyValue(): void
    {
        $form = $this->createForm();
        $form->setSkipEmptyValues();
        $form->addRule(['email'], 'email');
        $form->setValue('email', '');

        $form->validate();

        self::assertFalse($form->hasErrors());
    }

    public function testUniqueRuleExcludesCurrentRecord(): void
    {
        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects(self::once())
            ->method('validate')
            ->with(
                'alice@example.com',
                self::callback(static function (array|string $rule): bool {
                    return $rule[0] === 'unique'
                        && $rule['exclude'] === ['id' => [Operator::NE->value => 5]];
                }),
            );
        $form = new FormRequest($validator);
        $form->addRule(['email'], ['unique', 'resource' => 'users', 'target' => 'email']);
        $form->setExcludedId(5);
        $form->setValue('email', 'alice@example.com');

        $form->validate();
    }

    public function testGetFieldsFlattensNestedAttributeGroups(): void
    {
        $form = $this->createForm();
        $form->addRule(['id'], 'required');
        $form->addRule([['first', 'last']], 'required');

        self::assertSame(['id', 'first', 'last'], $form->getFields());
    }

    private function createForm(): FormRequest
    {
        return new FormRequest(new Validator(DIContainer::create()));
    }
}
