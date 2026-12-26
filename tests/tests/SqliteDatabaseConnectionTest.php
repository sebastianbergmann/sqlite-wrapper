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

use function sys_get_temp_dir;
use function uniqid;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\TestDox;
use SebastianBergmann\SqliteWrapper\Testing\TestCase;
use SebastianBergmann\SqliteWrapper\Testing\Testing;

#[CoversClass(SqliteDatabaseConnection::class)]
#[CoversClass(AbstractSqliteDatabaseConnection::class)]
#[CoversClass(ConnectionFailedException::class)]
#[CoversClass(StatementFailedException::class)]
#[CoversTrait(SqliteReadingDatabaseConnectionTrait::class)]
#[CoversTrait(SqliteWritingDatabaseConnectionTrait::class)]
#[CoversTrait(Testing::class)]
#[Medium]
#[TestDox('SqliteDatabaseConnection class')]
final class SqliteDatabaseConnectionTest extends TestCase
{
    /**
     * @return non-empty-array<non-empty-string, array{class-string<AbstractSqliteDatabaseConnection>}>
     */
    public static function connectionClassProvider(): array
    {
        return [
            'reading'             => [SqliteReadingDatabaseConnection::class],
            'writing'             => [SqliteWritingDatabaseConnection::class],
            'reading and writing' => [SqliteDatabaseConnection::class],
        ];
    }

    /**
     * @return non-empty-array<non-empty-string, array{string}>
     */
    public static function sqlWithoutStatementProvider(): array
    {
        return [
            'empty string' => [''],
            'whitespace'   => [" \n"],
            'comment'      => ['-- comment'],
        ];
    }

    /**
     * @param class-string<AbstractSqliteDatabaseConnection> $className
     */
    #[DataProvider('connectionClassProvider')]
    #[TestDox('Connecting to a database file that does not exist fails and does not create the file ($_dataName)')]
    public function testDoesNotCreateDatabaseFileThatDoesNotExist(string $className): void
    {
        $path = sys_get_temp_dir() . '/' . uniqid('sqlite-wrapper-does-not-exist-', true);

        try {
            $className::connect($path);
        } catch (ConnectionFailedException $e) {
            $this->assertStringContainsString('unable to open database file', $e->getMessage());
            $this->assertSame(0, $e->getCode());
            $this->assertNotNull($e->getPrevious());
            $this->assertFileDoesNotExist($path);

            return;
        }

        $this->fail('Exception was not raised');
    }

    public function testCanUseInMemoryDatabase(): void
    {
        $connection = SqliteDatabaseConnection::connect(':memory:');

        $connection->execute('CREATE TABLE test (a TEXT NOT NULL);');
        $connection->execute('INSERT INTO test (a) VALUES (?);', 'test');

        $this->assertSame(
            [
                [
                    'a' => 'test',
                ],
            ],
            $connection->query('SELECT a FROM test;'),
        );
    }

    public function testEnforcesForeignKeyConstraints(): void
    {
        $connection = $this->connectionForReadingAndWriting();

        $this->expectException(StatementFailedException::class);
        $this->expectExceptionMessageIs('Unable to execute statement: FOREIGN KEY constraint failed');

        $connection->execute('INSERT INTO child (parent_id) VALUES (?);', 1);
    }

    public function testSupportsTransactions(): void
    {
        $connection = $this->connectionForReadingAndWriting();

        $connection->execute('BEGIN;');
        $connection->execute('INSERT INTO parent (id) VALUES (?);', 1);
        $connection->execute('ROLLBACK;');

        $this->assertNumberOfRowsInTable(0, 'parent');

        $connection->execute('BEGIN;');
        $connection->execute('INSERT INTO parent (id) VALUES (?);', 1);
        $connection->execute('COMMIT;');

        $this->assertNumberOfRowsInTable(1, 'parent');
    }

    #[DataProvider('sqlWithoutStatementProvider')]
    #[TestDox('SQL that does not contain a statement is rejected ($_dataName)')]
    public function testRaisesAnExceptionWhenSqlDoesNotContainStatement(string $sql): void
    {
        $connection = $this->connectionForReadingAndWriting();

        $this->expectException(StatementFailedException::class);
        $this->expectExceptionMessageIs('SQL does not contain a statement');
        $this->expectExceptionCode(0);

        /** @phpstan-ignore argument.type */
        $connection->query($sql);
    }
}
