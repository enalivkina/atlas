<?php

declare(strict_types=1);

namespace Atlas\Validator\Rule;

use Atlas\Validator\Contract\RuleValidatorInterface;

final class SafeValidator implements RuleValidatorInterface
{
    public function validate(mixed $value, array $options = []): void {}
}
