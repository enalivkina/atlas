<?php

declare(strict_types=1);

namespace Atlas\Resource\FormRequest\Contract;

/**
 * Интерфейс фабрики запросов форм (Form Request Factory).
 *
 * Определяет контракт для динамического создания и инициализации объектов
 * валидации запросов (Form Requests). Используется для создания изолированных
 * классов валидации входящих данных, аналогично подходу в современных MVC-фреймворках.
 */
interface FormRequestFactoryInterface
{
    /**
     * Создает и настраивает экземпляр класса валидации формы.
     *
     * @param string $formClassName Полное имя класса (FQCN) конкретной формы, реализующей FormRequestInterface.
     * @return FormRequestInterface Экземпляр готового к валидации объекта запроса формы.
     * @throws \InvalidArgumentException Если переданный класс не существует или не реализует FormRequestInterface.
     */
    public function create(string $formClassName): FormRequestInterface;
}
