<?php

declare(strict_types=1);

namespace Atlas\Validator\Contract;

use Atlas\Validator\Exception\ValidationException;

/**
 * Интерфейс валидатора данных (Validator).
 *
 * Является высокоуровневым сервисом (менеджером) валидации. Он принимает проверяемое
 * значение и строку (или массив) с описанием правил, после чего делегирует проверки
 * конкретным классам, реализующим `RuleValidatorInterface`.
 */
interface ValidatorInterface
{
    /**
     * Запускает проверку значения на соответствие одному или нескольким правилам.
     *
     * @param mixed $value Проверяемое значение (входные данные из формы, массива или сущности).
     * @param string|array $rule Набор правил валидации.
     * @return void
     * @throws ValidationException Если значение не прошло проверку хотя бы по одному из указанных правил.
     */
    public function validate(mixed $value, string|array $rule): void;
}
