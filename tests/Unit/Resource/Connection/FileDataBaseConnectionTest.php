<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Resource\Connection;

use Atlas\Resource\Connection\ConnectionFactory;
use Atlas\Resource\Connection\Contract\DataBaseConnectionInterface;
use Atlas\Resource\Connection\FileDataBaseConnection;
use Atlas\Resource\Exception\InvalidQueryException;
use Atlas\Resource\File\ResourceDataFilter;
use Atlas\Resource\File\ResourceWriter;
use Atlas\Resource\Query\File\FileQueryBuilder;
use Codeception\PHPUnit\TestCase;

final class FileDataBaseConnectionTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = tempnam(sys_get_temp_dir(), 'atlas-file-db-');
        file_put_contents($this->path, '[]');
    }

    protected function tearDown(): void
    {
        foreach ([$this->path, $this->path . '.lock', $this->path . '.start'] as $path) {
            if (file_exists($path) === true) {
                unlink($path);
            }
        }
    }

    public function testFileResourceCrudKeepsDataFileConsistent(): void
    {
        $connection = (new ConnectionFactory())->createConnection([
            'driver' => 'file',
            'path' => $this->path,
        ]);
        $writer = (new ResourceWriter($connection))
            ->setResourceName($this->path)
            ->setAccessibleFields(['id', 'name']);

        self::assertSame(1, $writer->create(['name' => 'Alice']));
        self::assertSame(2, $writer->create(['name' => 'Bob']));

        $rows = json_decode(
            (string) file_get_contents($this->path),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        self::assertCount(2, $rows);
        self::assertSame(1, $rows[0]['id']);
        self::assertSame(2, $rows[1]['id']);
        self::assertArrayNotHasKey($this->path, $rows);

        $inFiltered = $this->createFilter($connection)->filterAll([
            'fields' => ['id', 'name'],
            'filter' => ['id' => ['$in' => [1, 2]]],
        ]);

        self::assertCount(2, $inFiltered);

        self::assertSame(1, $writer->update(1, ['name' => 'Alicia']));

        $updated = $this->createFilter($connection)->filterOne([
            'fields' => ['id', 'name'],
            'filter' => ['id' => ['$eq' => 1]],
        ]);

        self::assertSame('Alicia', $updated['name'] ?? null);
        self::assertSame(1, $writer->delete(2));

        $remaining = $this->createFilter($connection)->filterAll([
            'fields' => ['id', 'name'],
        ]);

        self::assertCount(1, $remaining);
    }

    public function testWriteReplacesFileAtomicallyAndKeepsPermissions(): void
    {
        chmod($this->path, 0640);
        clearstatcache(true, $this->path);
        $inodeBefore = fileinode($this->path);
        $connection = new FileDataBaseConnection([]);

        $connection->insert($this->path, ['name' => 'Alice']);

        clearstatcache(true, $this->path);
        self::assertNotSame($inodeBefore, fileinode($this->path));
        self::assertSame(0640, fileperms($this->path) & 0777);
        self::assertSame([], glob($this->path . '.tmp.*'));
    }

    public function testLockIsReleasedAfterFailedInsert(): void
    {
        $connection = new FileDataBaseConnection([]);
        $connection->insert($this->path, ['id' => 1, 'name' => 'Alice']);

        try {
            $connection->insert($this->path, ['id' => 1, 'name' => 'Duplicate']);
            self::fail('Ожидалось InvalidQueryException');
        } catch (InvalidQueryException) {
        }

        self::assertSame(2, $connection->insert($this->path, ['name' => 'Bob']));
    }

    public function testConcurrentInsertsDoNotLoseRecords(): void
    {
        $workerCount = 8;
        $startFile = $this->path . '.start';
        $autoloadPath = dirname(__DIR__, 4) . '/vendor/autoload.php';
        $workerCode = implode("\n", [
            'require ' . var_export($autoloadPath, true) . ';',
            '$path = $argv[1];',
            '$startFile = $argv[2];',
            'while (file_exists($startFile) === false) { usleep(1000); }',
            '$connection = new ' . FileDataBaseConnection::class . '(["path" => $path]);',
            '$connection->insert($path, ["name" => "Worker " . $argv[3]]);',
        ]);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $processes = [];

        for ($index = 0; $index < $workerCount; $index++) {
            $pipes = [];
            $process = proc_open(
                [PHP_BINARY, '-r', $workerCode, '--', $this->path, $startFile, (string) $index],
                $descriptors,
                $pipes,
            );
            self::assertIsResource($process);
            fclose($pipes[0]);
            $processes[] = [$process, $pipes];
        }

        file_put_contents($startFile, 'start');

        foreach ($processes as [$process, $pipes]) {
            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);

            self::assertSame(0, $exitCode, 'Ошибка worker-процесса: ' . $stderr . $stdout);
        }

        $rows = json_decode(
            (string) file_get_contents($this->path),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $names = array_column($rows, 'name');
        $ids = array_map('intval', array_column($rows, 'id'));
        sort($names);
        sort($ids);

        self::assertCount($workerCount, $rows);
        self::assertCount($workerCount, array_unique($names));
        self::assertSame(range(1, $workerCount), $ids);
    }

    private function createFilter(DataBaseConnectionInterface $connection): ResourceDataFilter
    {
        return (new ResourceDataFilter($connection, new FileQueryBuilder()))
            ->setResourceName($this->path)
            ->setAccessibleFields(['id', 'name'])
            ->setAccessibleFilters(['id', 'name'])
            ->setRelationships([]);
    }
}
