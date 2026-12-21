<?php

declare(strict_types=1);

namespace Atlas\Validator\Contract;

use Atlas\Validator\Exception\ValidationException;

/**
 * Интерфейс правила валидации (Rule Validator).
 *
 * Определяет контракт для создания изолированных классов конкретных проверок
 * (например, EmailValidator, RequiredValidator, StringValidator). Используется
 * внутри компонента форм или общей системы валидации данных приложения.
 */
interface RuleValidatorInterface
{
    /**
     * Проверяет переданное значение на соответствие правилу.
     *
     * Метод анализирует значение с учетом переданных опций конфигурации.
     * Если значение признается некорректным, метод прерывает выполнение, выбрасывая
     * специализированное исключение валидации с описанием ошибки.
     *
     * @param mixed $value Проверяемое значение (строка, число, массив и т.д.).
     * @param array $options Дополнительные параметры и опции для настройки правила (например, ['min' => 3, 'max' => 10]).
     * @return void
     * @throws ValidationException Если проверяемое значение не соответствует правилу валидации.
     */
    public function validate(mixed $value, array $options = []): void;
}
