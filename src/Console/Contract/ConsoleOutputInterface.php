<?php

declare(strict_types=1);

namespace Atlas\Console\Contract;

/**
 * Определяет контракт для вывода сообщений консольного приложения.
 *
 * Предоставляет методы для записи сообщений в стандартный поток вывода
 * и поток ошибок, вывода сообщений различных типов, а также управления
 * ресурсами потоков вывода.
 */
interface ConsoleOutputInterface
{
    /**
     * Записывает строку в стандартный поток вывода.
     *
     * @param string $message Сообщение для вывода.
     *
     * @return void
     */
    public function stdout(string $message): void;

    /**
     * Записывает строку в поток вывода ошибок.
     *
     * @param string $message Сообщение для вывода.
     *
     * @return void
     */
    public function stdErr(string $message): void;

    /**
     * Выводит сообщение об успешном выполнении операции.
     *
     * @param string $message Сообщение для вывода.
     *
     * @return void
     */
    public function success(string $message): void;

    /**
     * Выводит информационное сообщение об операции.
     *
     * @param string $message Сообщение для вывода.
     *
     * @return void
     */
    public function info(string $message): void;

    /**
     * Выводит предупреждающее сообщение об операции.
     *
     * @param string $message Сообщение для вывода.
     *
     * @return void
     */
    public function warning(string $message): void;

    /**
     * Выводит указанное количество строк.
     *
     * @param int $count Количество выводимых строк.
     *
     * @return void
     */
    public function writeLn(int $count = 1): void;

    /**
     * Устанавливает ресурс стандартного потока вывода.
     *
     * @param string $resource Ресурс потока вывода.
     *
     * @return void
     */
    public function setStdOut($resource): void;

    /**
     * Устанавливает ресурс потока вывода ошибок.
     *
     * @param string $resource Ресурс потока вывода ошибок.
     *
     * @return void
     */
    public function setStdErr($resource): void;

    /**
     * Отключает стандартный поток вывода от текущего процесса.
     *
     * @param resource|string $resource Ресурс, используемый для перенаправления вывода.
     *
     * @return void
     */
    public function detach($resource = '/dev/null'): void;
}
