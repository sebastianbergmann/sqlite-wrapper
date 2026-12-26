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

use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase as PhpunitTestCase;
use SebastianBergmann\CsvParser\FieldDefinition as CsvFieldDefinition;
use SebastianBergmann\CsvParser\Schema as CsvSchema;
use SebastianBergmann\CsvParser\Type as CsvType;
use SebastianBergmann\SqliteWrapper\AbstractSqliteDatabaseConnection;
use SebastianBergmann\SqliteWrapper\SqliteDatabaseConnection;
use SebastianBergmann\SqliteWrapper\SqliteReadingDatabaseConnectionTrait;
use SebastianBergmann\SqliteWrapper\SqliteWritingDatabaseConnectionTrait;

#[CoversTrait(Testing::class)]
#[UsesClass(AbstractSqliteDatabaseConnection::class)]
#[UsesClass(SqliteDatabaseConnection::class)]
#[UsesTrait(SqliteReadingDatabaseConnectionTrait::class)]
#[UsesTrait(SqliteWritingDatabaseConnectionTrait::class)]
#[Small]
#[TestDox('Testing trait')]
final class TestingTest extends PhpunitTestCase
{
    use Testing;
    private SqliteDatabaseConnection $connection;

    protected function setUp(): void
    {
        $this->connection = SqliteDatabaseConnection::connect(':memory:');

        $this->connection->execute('CREATE TABLE test (a TEXT NOT NULL, b INTEGER NOT NULL, c REAL NOT NULL) STRICT;');
        $this->connection->execute("INSERT INTO test (a, b, c) VALUES('test', 1234, 12.34);");
    }

    #[TestDox('assertQuery() succeeds when query result matches array')]
    public function testCanCompareQueryResultToArraySuccess(): void
    {
        $this->assertQuery(
            [
                [
                    'a' => 'test',
                    'b' => 1234,
                    'c' => 12.34,
                ],
            ],
            'SELECT * FROM test WHERE a = ?;',
            'test',
        );
    }

    #[TestDox('assertQuery() fails when query result does not match array')]
    public function testCanCompareQueryResultToArrayFailure(): void
    {
        $this->expectException(ExpectationFailedException::class);

        $this->assertQuery(
            [
            ],
            'SELECT * FROM test;',
        );
    }

    #[TestDox('assertTableEqualsArray() succeeds when table matches array')]
    public function testCanCompareTableToArraySuccess(): void
    {
        $this->assertTableEqualsArray(
            [
                [
                    'a' => 'test',
                    'b' => 1234,
                    'c' => 12.34,
                ],
            ],
            'test',
        );
    }

    #[TestDox('assertTableEqualsArray() succeeds when table and array are empty')]
    public function testCanCompareEmptyTableToEmptyArray(): void
    {
        $this->emptyTable('test');

        $this->assertTableEqualsArray(
            [
            ],
            'test',
        );
    }

    #[TestDox('assertTableEqualsArray() fails when number of rows does not match')]
    public function testCanCompareTableToArrayFailure(): void
    {
        $this->expectException(ExpectationFailedException::class);

        $this->assertTableEqualsArray(
            [
            ],
            'test',
        );
    }

    #[TestDox('assertTableEqualsArray() fails when values do not match')]
    public function testCanCompareTableToArrayWithDifferentValuesFailure(): void
    {
        $this->expectException(ExpectationFailedException::class);

        $this->assertTableEqualsArray(
            [
                [
                    'a' => 'test',
                    'b' => 5678,
                    'c' => 12.34,
                ],
            ],
            'test',
        );
    }

    #[TestDox('assertTableEqualsCsvFile() succeeds when table matches CSV file')]
    public function testCanCompareTableToCsvFileSuccess(): void
    {
        $this->assertTableEqualsCsvFile(
            __DIR__ . '/../../expectation/success.csv',
            'test',
            $this->csvSchema(),
        );
    }

    #[TestDox('assertTableEqualsCsvFile() fails when table does not match CSV file')]
    public function testCanCompareTableToCsvFileFailure(): void
    {
        $this->expectException(ExpectationFailedException::class);

        $this->assertTableEqualsCsvFile(
            __DIR__ . '/../../expectation/failure.csv',
            'test',
            $this->csvSchema(),
        );
    }

    #[TestDox('emptyTable() removes all rows from a table')]
    public function testCanEmptyTable(): void
    {
        $this->emptyTable('test');

        $this->assertNumberOfRowsInTable(0, 'test');
    }

    #[TestDox('emptyTable() resets the AUTOINCREMENT sequence of only the emptied table')]
    public function testCanEmptyTableThatUsesAutoincrement(): void
    {
        foreach (['one', 'two'] as $table) {
            $this->connection->execute('CREATE TABLE ' . $table . ' (id INTEGER PRIMARY KEY AUTOINCREMENT, a TEXT NOT NULL) STRICT;');
            $this->connection->execute('INSERT INTO ' . $table . ' (a) VALUES(?), (?);', 'first', 'second');
        }

        $this->emptyTable('ONE');

        $this->connection->execute('DELETE FROM two;');

        $this->connection->execute('INSERT INTO one (a) VALUES(?);', 'third');
        $this->connection->execute('INSERT INTO two (a) VALUES(?);', 'third');

        $this->assertTableEqualsArray([['id' => 1, 'a' => 'third']], 'one');
        $this->assertTableEqualsArray([['id' => 3, 'a' => 'third']], 'two');
    }

    protected function connectionForTesting(): SqliteDatabaseConnection
    {
        return $this->connection;
    }

    private function csvSchema(): CsvSchema
    {
        return CsvSchema::from(
            CsvFieldDefinition::from(1, 'a', CsvType::string()),
            CsvFieldDefinition::from(2, 'b', CsvType::integer()),
            CsvFieldDefinition::from(3, 'c', CsvType::float()),
        );
    }
}
