<?php

declare(strict_types=1);

namespace Atlas\Resource\FormRequest;

use Atlas\Resource\FormRequest\Contract\FormRequestInterface;
use Atlas\Resource\Query\Operator;
use Atlas\Validator\Contract\ValidatorInterface;
use Atlas\Validator\Exception\ValidationException;
use InvalidArgumentException;
use Psr\Http\Message\ServerRequestInterface;

abstract class AbstractFormRequest implements FormRequestInterface
{
    protected bool $skipEmptyValues = false;
    private array $errors = [];
    private array $values = [];
    private array $dynamicRules = [];
    private ?int $excludedId = null;

    public function __construct(
        private readonly ValidatorInterface $validator,
    ) {}

    public function rules(): array
    {
        return [];
    }

    public function addRule(array $attributes, array|string $rule): void
    {
        $this->dynamicRules[] = [$attributes, $rule];
    }

    public function validate(): void
    {
        $values = $this->getValues();

        foreach ($this->getRules() as $rule) {
            if (count($rule) !== 2) {
                throw new InvalidArgumentException('Правила должны быть заданы в формате [[аттрибуты], правило]');
            }

            $this->validateByRule($values, $rule[0], $rule[1]);
        }
    }

    private function validateByRule(array $values, array $attributes, array|string $rule): void
    {
        foreach ($attributes as $attribute) {
            $value = $this->getValueToValidate($attribute, $values);

            if (
                $this->skipEmptyValues === true
                && ($value === '' || $value === null)
                && $this->isRequiredRule($rule) === false
            ) {
                continue;
            }

            try {
                $this->validator->validate($value, $this->prepareRule($rule));
            } catch (ValidationException $e) {
                $this->addAttributesError($attribute, $e->getMessage());
            }
        }
    }

    private function isRequiredRule(array|string $rule): bool
    {
        if (is_string($rule) === true) {
            $ruleNames = array_map('trim', explode('|', $rule));

            return in_array('required', $ruleNames, true);
        }

        return ($rule[0] ?? null) === 'required';
    }

    private function prepareRule(array|string $rule): array|string
    {
        if ($this->excludedId === null) {
            return $rule;
        }

        if (is_array($rule) === false) {
            return $rule;
        }

        if (($rule[0] ?? null) !== 'unique') {
            return $rule;
        }

        if (isset($rule['exclude']) === true) {
            return $rule;
        }

        $rule['exclude'] = ['id' => [Operator::NE->value => $this->excludedId]];

        return $rule;
    }

    private function getValueToValidate(string|array $attribute, array $values): mixed
    {
        if (is_string($attribute) === true) {
            return $values[$attribute] ?? null;
        }

        $valuesList = [];

        foreach ($attribute as $attributeName) {
            $valuesList[] = $values[$attributeName] ?? null;
        }

        return $valuesList;
    }

    public function addError(string $attribute, string $message): void
    {
        $this->errors[$attribute][] = $message;
    }

    private function addAttributesError(array|string $attributes, string $rule): void
    {
        if (is_string($attributes) === true) {
            $this->addError($attributes, $rule);

            return;
        }

        foreach ($attributes as $attribute) {
            $this->addError($attribute, $rule);
        }
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function setSkipEmptyValues(): void
    {
        $this->skipEmptyValues = true;
    }

    public function setExcludedId(int $id): void
    {
        $this->excludedId = $id;
    }

    public function getValues(): array
    {
        return $this->values;
    }

    public function setValue(string $name, mixed $value): void
    {
        $this->values[$name] = $value;
    }

    public function hydrateFromRequest(ServerRequestInterface $request): void
    {
        $data = $request->getParsedBody();

        if (is_object($data) === true) {
            $data = get_object_vars($data);
        }

        if (is_array($data) === false) {
            return;
        }

        foreach ($this->getFields() as $fieldName) {
            if (array_key_exists($fieldName, $data) === false) {
                continue;
            }

            $this->setValue($fieldName, $data[$fieldName]);
        }
    }

    public function getFields(): array
    {
        $fields = [];

        foreach ($this->getRules() as $rule) {
            $attributes = $rule[0] ?? [];

            if (is_array($attributes) === false) {
                $attributes = [$attributes];
            }

            $this->collectFieldNames($attributes, $fields);
        }

        return array_values(array_unique($fields));
    }

    private function collectFieldNames(array $attributes, array &$fields): void
    {
        foreach ($attributes as $attribute) {
            if (is_array($attribute) === true) {
                $this->collectFieldNames($attribute, $fields);

                continue;
            }

            if (is_string($attribute) === false) {
                continue;
            }

            $fields[] = $attribute;
        }
    }

    protected function getRules(): array
    {
        return array_merge($this->rules(), $this->dynamicRules);
    }

    public function hasErrors(): bool
    {
        return count($this->errors) > 0;
    }

    public function clearErrors(): void
    {
        $this->errors = [];
    }

    public function clearRules(): void
    {
        $this->dynamicRules = [];
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->values);
    }

    public function get(string $name, mixed $default = null): mixed
    {
        return $this->values[$name] ?? $default;
    }
}
