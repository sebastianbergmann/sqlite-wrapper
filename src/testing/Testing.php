<?php declare(strict_types=1);
/*
 * This file is part of sebastian/sqlite-wrapper.
 *
 * (c) Sebastian Bergmann <sebastian@phpunit.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace SebastianBergmann\SqliteWrapper\Testing;

use function array_keys;
use function count;
use function implode;
use function iterator_to_array;
use function sprintf;
use PHPUnit\Framework\Assert;
use SebastianBergmann\CsvParser\Parser as CsvParser;
use SebastianBergmann\CsvParser\Schema as CsvSchema;
use SebastianBergmann\SqliteWrapper\SqliteDatabaseConnection;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise
 */
trait Testing
{
    /**
     * @param non-empty-string $path
     * @param non-empty-string $tableName
     */
    final protected function assertTableEqualsCsvFile(string $path, string $tableName, CsvSchema $schema): void
    {
        $this->assertTableEqualsArray(
            /** @phpstan-ignore argument.type */
            iterator_to_array($this->csvParser()->parse($path, $schema)),
            $tableName,
        );
    }

    /**
     * @param list<array<string, float|int|string>> $expected
     * @param non-empty-string                      $tableName
     */
    final protected function assertTableEqualsArray(array $expected, string $tableName): void
    {
        $this->assertNumberOfRowsInTable(count($expected), $tableName);

        if ($expected === []) {
            return;
        }

        $this->assertQuery(
            $expected,
            sprintf(
                'SELECT %s FROM %s;',
                implode(', ', array_keys($expected[0])),
                $tableName,
            ),
        );
    }

    /**
     * @param non-negative-int $expected
     * @param non-empty-string $tableName
     */
    final protected function assertNumberOfRowsInTable(int $expected, string $tableName): void
    {
        $result = $this->connectionForTesting()->query(
            sprintf(
                'SELECT COUNT(*) AS count FROM %s;',
                $tableName,
            ),
        );

        Assert::assertSame($expected, $result[0]['count']);
    }

    /**
     * @param list<array<string, float|int|string>> $expected
     * @param non-empty-string                      $query
     */
    final protected function assertQuery(array $expected, string $query, float|int|string ...$parameters): void
    {
        /* @phpstan-ignore argument.named */
        Assert::assertSame($expected, $this->connectionForTesting()->query($query, ...$parameters));
    }

    /**
     * @param non-empty-string $table
     */
    final protected function emptyTable(string $table): void
    {
        $connection = $this->connectionForTesting();

        $connection->execute(
            sprintf(
                'DELETE FROM %s;',
                $table,
            ),
        );

        // The sqlite_sequence table only exists when the database has (or had) a table that uses AUTOINCREMENT
        if ($connection->query('SELECT name FROM sqlite_master WHERE name = ?;', 'sqlite_sequence') === []) {
            return;
        }

        $connection->execute('DELETE FROM sqlite_sequence WHERE name = ? COLLATE NOCASE;', $table);
    }

    abstract protected function connectionForTesting(): SqliteDatabaseConnection;

    private function csvParser(): CsvParser
    {
        $parser = new CsvParser;

        $parser->ignoreFirstLine();
        $parser->setSeparator(';');

        return $parser;
    }
}
