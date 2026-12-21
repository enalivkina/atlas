<?php

declare(strict_types=1);

namespace Atlas\Console\Contract;

use Atlas\Console\Command\CommandDefinition;

/**
 * Определяет контракт для работы с входными данными консольной команды.
 *
 * Предоставляет методы для регистрации и получения аргументов и опций
 * команды, а также для управления её определением и дополнительными
 * настройками консольного вызова.
 */
interface ConsoleInputInterface
{
    /**
     * Возвращает объект описания вызванной команды.
     *
     * @return CommandDefinition Объект описания команды.
     */
    public function getDefinition(): CommandDefinition;

    /**
     * Регистрирует плагины консольного приложения.
     *
     * @param array $plugins Неймспейсы зарегистрированных плагинов.
     *
     * @return void
     */
    public function addPlugins(array $plugins): void;

    /**
     * Возвращает название вызываемой команды.
     *
     * @return string|null Название команды или null, если команда не указана.
     */
    public function getFirstArgument(): string|null;

    /**
     * Регистрирует объект описания консольного вызова.
     *
     * @param ConsoleCommandInterface $command Инстанс вызываемой команды.
     *
     * @return void
     */
    public function bindDefinitions(ConsoleCommandInterface $command): void;

    /**
     * Устанавливает значение аргумента команды.
     *
     * @param string      $name  Имя аргумента.
     * @param string|null $value Значение аргумента.
     *
     * @return void
     */
    public function setArgumentValue(string $name, null|string $value): void;

    /**
     * Проверяет наличие зарегистрированного аргумента.
     *
     * @param string $name Имя аргумента.
     *
     * @return bool true, если аргумент зарегистрирован, иначе false.
     */
    public function hasArgument(string $name): bool;

    /**
     * Возвращает значение аргумента команды.
     *
     * @param string $name Имя аргумента.
     *
     * @return int|string Значение аргумента.
     */
    public function getArgument(string $name): int|string;

    /**
     * Регистрирует опцию по умолчанию.
     *
     * @param string $name        Имя опции.
     * @param string $description Описание опции.
     *
     * @return void
     */
    public function addDefaultOption(string $name, string $description): void;

    /**
     * Проверяет наличие установленной опции команды.
     *
     * @param string $name Имя опции.
     *
     * @return bool true, если опция установлена, иначе false.
     */
    public function hasOption(string $name): bool;

    /**
     * Возвращает зарегистрированные опции по умолчанию.
     *
     * @return array Массив зарегистрированных опций.
     */
    public function getDefaultOptions(): array;

    /**
     * Принудительно активирует опцию команды.
     *
     * @param string $name Имя опции.
     *
     * @return void
     */
    public function enableOption(string $name): void;

    /**
     * Возвращает значение опции команды.
     *
     * @param string $name Имя опции.
     * @return bool|string Значение опции или признак её наличия.
     */
    public function getOptionValue(string $name): bool|string;
}
