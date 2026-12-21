<?php

declare(strict_types=1);

namespace Atlas\Console;

use Atlas\Console\Command\CommandDefinition;
use Atlas\Console\Contract\ConsoleCommandInterface;
use Atlas\Console\Contract\ConsoleInputInterface;
use Atlas\Console\Contract\ConsoleInputPluginInterface;
use Atlas\Console\Enum\ConsoleEvent;
use Atlas\Container\ContainerInterface;
use Atlas\EventDispatcher\Contract\EventDispatcherInterface;
use Atlas\EventDispatcher\Message;

final class ConsoleInput implements ConsoleInputInterface
{
    private array $tokens;
    private array $arguments = [];
    private array $defaultOptions = [];
    private array $options = [];
    private CommandDefinition $definition;

    public function __construct(
        private readonly ContainerInterface $container,
        private readonly EventDispatcherInterface $dispatcher,
    ) {
        $argv ??= $_SERVER['argv'] ?? [];

        array_shift($argv);

        $this->tokens = $argv;
    }

    public function getDefinition(): CommandDefinition
    {
        return $this->definition;
    }

    public function addPlugins(array $plugins): void
    {
        foreach ($plugins as $plugin) {
            if (is_subclass_of($plugin, ConsoleInputPluginInterface::class) === false) {
                throw new \InvalidArgumentException('Класс плагина не соответствует интерфейсу' . ConsoleInputPluginInterface::class);
            }

            $this->container->call($plugin, 'init');
        }
    }

    public function getFirstArgument(): string|null
    {
        return $this->tokens[0] ?? null;
    }

    public function bindDefinitions(ConsoleCommandInterface $command): void
    {
        $this->arguments = [];
        $this->options = array_fill_keys(array_keys($this->defaultOptions), false);

        $this->dispatcher->trigger(ConsoleEvent::INPUT_BEFORE_PARSE->value, new Message($this));

        $this->definition = new CommandDefinition($command::getSignature(), $command::getDescription());

        $this->parse();

        $this->dispatcher->trigger(ConsoleEvent::INPUT_AFTER_PARSE->value, new Message($this));

        $this->validate();
        $this->setDefaults();

        $this->dispatcher->trigger(ConsoleEvent::INPUT_AFTER_VALIDATE->value, new Message($this));
    }

    public function setArgumentValue(string $name, null|string $value): void
    {
        $this->arguments[$name] = is_numeric($value) === true ? (int) $value : $value;
    }

    public function hasArgument(string $name): bool
    {
        return isset($this->arguments[$name]) === true;
    }

    public function getArgument(string $name): int|string
    {
        if (array_key_exists($name, $this->arguments) === false) {
            throw new \InvalidArgumentException(sprintf('Аргумент "%s" не существует', $name));
        }

        return $this->arguments[$name];
    }

    public function addDefaultOption(string $name, string $description): void
    {
        $this->defaultOptions[$name] = [
            'name' => $name,
            'hasValue' => false,
            'description' => $description,
        ];
    }

    public function hasOption(string $name): bool
    {
        return array_key_exists($name, $this->options) === true && $this->options[$name] !== false;
    }

    public function getDefaultOptions(): array
    {
        return $this->defaultOptions;
    }

    public function enableOption(string $name): void
    {
        $this->options[$name] = true;
    }

    public function getOptionValue(string $name): bool|string
    {
        if (array_key_exists($name, $this->options) === false) {
            throw new \InvalidArgumentException(sprintf('Опция "--%s" не существует', $name));
        }

        $value = $this->options[$name];

        if (is_string($value) === true) {
            return $value;
        }

        return $value === true;
    }

    private function parseArgument(string $arg): void
    {
        foreach ($this->definition->getArguments() as $name) {
            if (isset($this->arguments[$name]) === true) {
                continue;
            }

            $this->setArgumentValue($name, $arg);

            return;
        }

        throw new \InvalidArgumentException('Слишком много аргументов. Ожидается аргументов: ' . count($this->arguments));
    }

    private function setOptionValue(string $name, string $value): void
    {
        $this->options[$name] = $value;
    }

    private function isParametrizedOption(string $name): bool
    {
        $optionDto = $this->defaultOptions[$name] ?? $this->definition->getOptionDefinition($name);

        if ($optionDto === []) {
            throw new \InvalidArgumentException(sprintf('Опция "--%s" не существует', $name));
        }

        return ($optionDto['hasValue'] ?? false) === true;
    }

    private function parse(): void
    {
        $needParseValue = false;
        $optionName = null;

        foreach ($this->tokens as $key => $token) {
            if ($key === 0) {
                continue;
            }

            if ($needParseValue === true) {
                $this->setOptionValue($optionName, $token);
                $needParseValue = false;

                continue;
            }

            if ($this->isOption($token) === false) {
                $this->parseArgument($token);

                continue;
            }

            $optionName = $this->normalizeOptionName($token);

            $needParseValue = $this->isParametrizedOption($optionName) === true;

            $this->enableOption($optionName);
        }
    }

    private function validate(): void
    {
        foreach ($this->definition->getArguments() as $arg) {
            if (isset($this->arguments[$arg]) === false && $this->definition->isRequired($arg) === true) {
                throw new \InvalidArgumentException('Не указан обязательный параметр ' . $arg);
            }
        }

        foreach ($this->options as $name => $value) {
            if ($this->isParametrizedOption($name) === true && $value === true) {
                throw new \InvalidArgumentException('Не задано значение параметризированной опции ' . $name);
            }
        }
    }

    private function setDefaults(): void
    {
        foreach ($this->definition->getArguments() as $arg) {
            if (isset($this->arguments[$arg]) === false && $this->definition->isRequired($arg) === false) {
                $defaultValue = $this->definition->getDefaultValue($arg);

                if ($defaultValue === null) {
                    continue;
                }

                $this->setArgumentValue($arg, $defaultValue);
            }
        }
    }

    private function isOption(string $token): bool
    {
        return $token !== $this->normalizeOptionName($token);
    }

    private function normalizeOptionName(string $name): string
    {
        if (str_starts_with($name, '--') === true) {
            return substr($name, strlen('--'));
        }

        if (str_starts_with($name, '-') === true) {
            return substr($name, strlen('-'));
        }

        return $name;
    }
}
