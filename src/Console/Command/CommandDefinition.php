<?php

declare(strict_types=1);

namespace Atlas\Console\Command;

use Atlas\Console\Dto\CommandInfoDTO;

final class CommandDefinition
{
    private CommandInfoDTO $commandInfoDTO;
    private array $arguments = [];
    private array $options = [];

    public function __construct(string $signature, string $description)
    {
        $this->commandInfoDTO = new CommandInfoDTO();
        $this->initDefinitions($signature);
        $this->commandInfoDTO->description = $description;
    }

    public function getArguments(): array
    {
        return array_keys($this->arguments);
    }

    public function getOptions(): array
    {
        return array_keys($this->options);
    }

    public function getCommandName(): string
    {
        return $this->commandInfoDTO->name;
    }

    public function getCommandNamespace(): string
    {
        return $this->commandInfoDTO->namespace;
    }

    public function getCommandDescription(): string
    {
        return $this->commandInfoDTO->description;
    }

    public function getArgumentDefinition(string $name): array
    {
        return $this->arguments[$name] ?? [];
    }

    public function getOptionDefinition(string $name): array
    {
        return $this->options[$name] ?? [];
    }

    public function isRequired(string $name): bool
    {
        return isset($this->arguments[$name]) === true && $this->arguments[$name]['required'] === true;
    }

    public function getDefaultValue(string $name): mixed
    {
        return ($this->arguments[$name] ?? [])['default'] ?? null;
    }

    private function initDefinitions(string $signature): void
    {
        if (preg_match('/^([\w\S]+)/', $signature, $nameMatches) !== 1) {
            throw new \InvalidArgumentException('Не удалось определить имя команды');
        }

        $fullName = explode(':', $nameMatches[1]);

        if (count($fullName) !== 2) {
            throw new \InvalidArgumentException('Не удалось выделить неймспейс команды');
        }

        $this->commandInfoDTO->namespace = $fullName[0];
        $this->commandInfoDTO->name = $fullName[1];

        preg_match_all('/{\s*(.*?)\s*}/', $signature, $tokenMatches);

        foreach ($tokenMatches[1] as $tokenMatch) {
            if (preg_match('/--(.*)/', $tokenMatch) === 1) {
                $this->initOption($tokenMatch);

                continue;
            }

            $this->initArgument($tokenMatch);
        }
    }

    private function initOption(string $option): void
    {
        if (preg_match('/^--([\w-]+)/', $option, $nameMatches) !== 1) {
            throw new \InvalidArgumentException("Не удалось определить имя опции: $option");
        }

        $name = $nameMatches[1];

        if (isset($this->options[$name]) === true) {
            throw new \InvalidArgumentException("Опция '$name' уже определена");
        }

        $optionDTO = [
            'name' => $name,
            'hasValue' => str_contains($option, '='),
        ];

        if (preg_match('/:(.*)$/', $option, $descriptionMatch) === 1) {
            $optionDTO['description'] = trim($descriptionMatch[1]);
        }

        $this->options[$name] = $optionDTO;
    }

    private function initArgument(string $arg): void
    {
        if (preg_match('/^([\w-]+)/', $arg, $nameMatches) !== 1) {
            throw new \InvalidArgumentException("Не удалось определить имя аргумента: $arg");
        }

        $name = $nameMatches[1];

        if (isset($this->arguments[$name])) {
            throw new \InvalidArgumentException("Аргумент '$name' уже определен");
        }

        $argumentDTO = ['name' => $name, 'required' => str_contains($arg, '?') === false];

        if (preg_match('/:(.*)$/', $arg, $descriptionMatch) === 1) {
            $argumentDTO['description'] = trim($descriptionMatch[1]);
        }

        if (preg_match('/=(\w+)/', $arg, $defaultMatch) === 1) {
            $argumentDTO['default'] = $defaultMatch[1];
        }

        $this->arguments[$name] = $argumentDTO;
    }
}
