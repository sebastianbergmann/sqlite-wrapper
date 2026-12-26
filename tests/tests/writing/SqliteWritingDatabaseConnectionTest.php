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

use const SQLITE3_ASSOC;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\TestDox;
use SebastianBergmann\SqliteWrapper\Testing\TestCase;
use SebastianBergmann\SqliteWrapper\Testing\Testing;
use SQLite3Exception;
use SQLite3Result;

#[CoversClass(SqliteWritingDatabaseConnection::class)]
#[CoversClass(AbstractSqliteDatabaseConnection::class)]
#[CoversClass(ParameterMismatchException::class)]
#[CoversClass(StatementFailedException::class)]
#[CoversClass(StatementReturnedResultException::class)]
#[CoversTrait(Testing::class)]
#[CoversTrait(SqliteWritingDatabaseConnectionTrait::class)]
#[Medium]
#[TestDox('SqliteWritingDatabaseConnection class')]
final class SqliteWritingDatabaseConnectionTest extends TestCase
{
    public function testCanExecuteWriteStatement(): void
    {
        $connection = $this->connectionForWriting();

        $connection->execute(
            'INSERT INTO test (a, b, c) VALUES(?, ?, ?);',
            'test',
            1234,
            12.34,
        );

        $result = $this->nativeConnection()->query('SELECT * FROM test;');

        $this->assertInstanceOf(SQLite3Result::class, $result);

        $this->assertSame(
            [
                [
                    'a' => 'test',
                    'b' => 1234,
                    'c' => 12.34,
                ],
            ],
            $result->fetchAll(SQLITE3_ASSOC),
        );
    }

    public function testRaisesAnExceptionWhenParameterCountDoesNotMatch(): void
    {
        $connection = $this->connectionForWriting();

        $this->expectException(ParameterMismatchException::class);

        $connection->execute(
            'INSERT INTO test (a, b, c) VALUES(?, ?, ?);',
            'test',
            1234,
        );
    }

    public function testRaisesAnExceptionWhenStatementCannotBePrepared(): void
    {
        $connection = $this->connectionForWriting();

        $this->expectException(StatementFailedException::class);

        $connection->execute('INSERT INTO ...;');
    }

    public function testRaisesAnExceptionWhenStatementFailsToExecute(): void
    {
        $connection = $this->connectionForWriting();

        $connection->execute('INSERT INTO parent (id) VALUES(?);', 1);

        try {
            $connection->execute('INSERT INTO parent (id) VALUES(?);', 1);
        } catch (StatementFailedException $e) {
            $this->assertStringContainsString('UNIQUE constraint failed', $e->getMessage());
            $this->assertSame(19, $e->getCode());
            $this->assertInstanceOf(SQLite3Exception::class, $e->getPrevious());

            return;
        }

        $this->fail('Exception was not raised');
    }

    public function testDoesNotExecuteFirstStatementWhenThereIsMoreThanOne(): void
    {
        try {
            $this->connectionForWriting()->execute('INSERT INTO parent (id) VALUES(1); INSERT INTO parent (id) VALUES(2);');
        } catch (StatementFailedException $e) {
            $this->assertSame('SQL contains more than one statement', $e->getMessage());
            $this->assertNumberOfRowsInTable(0, 'parent');

            return;
        }

        $this->fail('Exception was not raised');
    }

    public function testRaisesAnExceptionWhenStatementReturnsResult(): void
    {
        $this->expectException(StatementReturnedResultException::class);
        $this->expectExceptionMessageIs('Statement unexpectedly returned a result');

        $this->connectionForReadingAndWriting()->execute('SELECT * FROM test;');
    }
}
