<?php

declare(strict_types=1);

namespace Atlas\Console\Contract;

/**
 * Определяет контракт ядра консольного приложения.
 *
 * Предоставляет методы для получения метаданных приложения,
 * регистрации команд и обработки консольного вызова.
 */
interface ConsoleKernelInterface
{
    /**
     * Возвращает имя приложения.
     *
     * @return string Имя приложения.
     */
    public function getAppName(): string;

    /**
     * Возвращает версию приложения.
     *
     * @return string Версия приложения.
     */
    public function getVersion(): string;

    /**
     * Возвращает карту зарегистрированных команд.
     *
     * @return array Карта команд приложения.
     */
    public function getCommands(): array;

    /**
     * Регистрирует неймспейсы консольных команд.
     *
     * @param array $commandNamespaces Неймспейсы, содержащие консольные команды.
     *
     * @return void
     */
    public function registerCommandNamespaces(array $commandNamespaces): void;

    /**
     * Обрабатывает консольный вызов.
     *
     * Выполняет поиск и запуск соответствующей команды
     * и возвращает статус её выполнения.
     *
     * @return int Статус выполнения команды.
     */
    public function handle(): int;

    /**
     * Завершает работу консольного приложения.
     *
     * Выполняется после обработки консольного вызова
     * с переданным статусом завершения.
     *
     * @param int $status Статус завершения приложения.
     *
     * @return never
     */
    public function terminate(int $status): never;
}
