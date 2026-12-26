<?php declare(strict_types=1);
/*
 * This file is part of sebastian/sqlite-wrapper.
 *
 * (c) Sebastian Bergmann <sebastian@phpunit.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace SebastianBergmann\SqliteWrapper;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\TestDox;
use ReflectionProperty;
use SebastianBergmann\SqliteWrapper\Testing\TestCase;
use SebastianBergmann\SqliteWrapper\Testing\Testing;
use SQLite3;
use SQLite3Exception;

#[CoversClass(SqliteReadingDatabaseConnection::class)]
#[CoversClass(AbstractSqliteDatabaseConnection::class)]
#[CoversClass(ParameterMismatchException::class)]
#[CoversClass(StatementFailedException::class)]
#[CoversClass(StatementDidNotReturnResultException::class)]
#[CoversTrait(Testing::class)]
#[CoversTrait(SqliteReadingDatabaseConnectionTrait::class)]
#[Medium]
#[TestDox('SqliteReadingDatabaseConnection class')]
final class SqliteReadingDatabaseConnectionTest extends TestCase
{
    /**
     * @return non-empty-array<non-empty-string, array{non-empty-string}>
     */
    public static function overflowProvider(): array
    {
        return [
            'first row'  => ['SELECT abs(-9223372036854775807 - a) AS b FROM (SELECT 1 AS a);'],
            'second row' => ['SELECT abs(-9223372036854775807 - a) AS b FROM (SELECT 0 AS a UNION ALL SELECT 1);'],
        ];
    }

    /**
     * @return non-empty-array<non-empty-string, array{non-empty-string}>
     */
    public static function writeStatementProvider(): array
    {
        return [
            'INSERT'           => ["INSERT INTO test (a, b, c) VALUES('test', 1234, 12.34);"],
            'INSERT RETURNING' => ["INSERT INTO test (a, b, c) VALUES('test', 1234, 12.34) RETURNING a;"],
        ];
    }

    protected function setUp(): void
    {
        $this->nativeConnection()->exec("INSERT INTO test (a, b, c) VALUES('test', 1234, 12.34);");
    }

    public function testExecutesReadStatement(): void
    {
        $connection = $this->connectionForReading();

        $result = $connection->query(
            'SELECT * FROM test WHERE a = ?;',
            'test',
        );

        $this->assertSame(
            [
                [
                    'a' => 'test',
                    'b' => 1234,
                    'c' => 12.34,
                ],
            ],
            $result,
        );
    }

    public function testExecutesReadStatementThatReturnsMultipleRows(): void
    {
        $this->nativeConnection()->exec("INSERT INTO test (a, b, c) VALUES('another', 5678, 56.78);");

        $this->assertSame(
            [
                [
                    'a' => 'another',
                ],
                [
                    'a' => 'test',
                ],
            ],
            $this->connectionForReading()->query('SELECT a FROM test ORDER BY a;'),
        );
    }

    public function testExecutesReadStatementThatReturnsNoRows(): void
    {
        $this->assertSame(
            [],
            $this->connectionForReading()->query('SELECT * FROM test WHERE a = ?;', 'does not exist'),
        );
    }

    public function testBindsParametersInOrderAndUsingTheirType(): void
    {
        $this->assertSame(
            [
                [
                    'a' => 'text',
                    'b' => 'integer',
                    'c' => 'real',
                ],
            ],
            $this->connectionForReading()->query(
                'SELECT typeof(?) AS a, typeof(?) AS b, typeof(?) AS c;',
                '1',
                1,
                1.0,
            ),
        );
    }

    public function testDoesNotConsiderQuestionMarkInStringLiteralToBePlaceholder(): void
    {
        $this->assertSame(
            [
                [
                    'a' => '?',
                    'b' => 'value',
                ],
            ],
            $this->connectionForReading()->query("SELECT '?' AS a, ? AS b;", 'value'),
        );
    }

    public function testAcceptsWhitespaceAfterStatement(): void
    {
        $this->assertSame(
            [
                [
                    'a' => 1,
                ],
            ],
            $this->connectionForReading()->query("SELECT 1 AS a;\n  "),
        );
    }

    public function testRaisesAnExceptionWhenParameterCountDoesNotMatch(): void
    {
        $connection = $this->connectionForReading();

        $this->expectException(ParameterMismatchException::class);
        $this->expectExceptionMessageIs('Number of parameters does not match number of placeholders');

        $connection->query(
            'SELECT * FROM test WHERE a = ?;',
        );
    }

    public function testRaisesAnExceptionWhenStatementCannotBePrepared(): void
    {
        try {
            $this->connectionForReading()->query('SELECT * FROM');
        } catch (StatementFailedException $e) {
            $this->assertStringContainsString('incomplete input', $e->getMessage());
            $this->assertSame(1, $e->getCode());
            $this->assertInstanceOf(SQLite3Exception::class, $e->getPrevious());

            return;
        }

        $this->fail('Exception was not raised');
    }

    /**
     * @param non-empty-string $sql
     */
    #[DataProvider('overflowProvider')]
    #[TestDox('Raises an exception when statement fails to execute ($_dataName)')]
    public function testRaisesAnExceptionWhenStatementFailsToExecute(string $sql): void
    {
        try {
            $this->connectionForReading()->query($sql);
        } catch (StatementFailedException $e) {
            $this->assertStringContainsString('integer overflow', $e->getMessage());
            $this->assertSame(1, $e->getCode());
            $this->assertInstanceOf(SQLite3Exception::class, $e->getPrevious());

            return;
        }

        $this->fail('Exception was not raised');
    }

    /**
     * @param non-empty-string $sql
     */
    #[DataProvider('writeStatementProvider')]
    #[TestDox('Does not execute $_dataName statement')]
    public function testDoesNotExecuteWriteStatement(string $sql): void
    {
        try {
            $this->connectionForReadingAndWriting()->query($sql);
        } catch (StatementDidNotReturnResultException $e) {
            $this->assertSame('Statement did not return a result', $e->getMessage());
            $this->assertNumberOfRowsInTable(1, 'test');

            return;
        }

        $this->fail('Exception was not raised');
    }

    public function testRaisesAnExceptionWhenStatementThatDoesNotWriteDoesNotReturnResult(): void
    {
        $connection = $this->connectionForReading();

        $this->expectException(StatementDidNotReturnResultException::class);

        $connection->query('BEGIN;');
    }

    public function testOpensDatabaseReadOnly(): void
    {
        $connection = new ReflectionProperty(AbstractSqliteDatabaseConnection::class, 'connection')->getValue($this->connectionForReading());

        $this->assertInstanceOf(SQLite3::class, $connection);

        $this->expectException(SQLite3Exception::class);
        $this->expectExceptionMessageIs('attempt to write a readonly database');

        $connection->exec('DELETE FROM test;');
    }
}
