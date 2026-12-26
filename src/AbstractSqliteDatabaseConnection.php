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

use function count;
use function strlen;
use function substr;
use function trim;
use Error;
use Exception as NativeException;
use SQLite3;
use SQLite3Exception;
use SQLite3Stmt;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise
 */
abstract readonly class AbstractSqliteDatabaseConnection
{
    private SQLite3 $connection;

    /**
     * @param non-empty-string $path
     *
     * @throws ConnectionFailedException
     */
    final public static function connect(string $path): static
    {
        try {
            $connection = new SQLite3($path, static::flags());

            $connection->enableExceptions(true);
            $connection->exec('PRAGMA foreign_keys = ON;');
        } catch (NativeException $e) {
            throw new ConnectionFailedException(
                $e->getMessage(),
                $e->getCode(),
                $e,
            );
        }

        /** @phpstan-ignore new.staticInAbstractClassStaticMethod */
        return new static($connection);
    }

    final private function __construct(SQLite3 $connection)
    {
        $this->connection = $connection;
    }

    /**
     * @param non-empty-string        $sql
     * @param array<float|int|string> $parameters
     *
     * @throws ParameterMismatchException
     * @throws StatementFailedException
     */
    final protected function prepare(string $sql, array $parameters): SQLite3Stmt
    {
        try {
            $statement = $this->connection->prepare($sql);

            if ($statement === false) {
                throw new StatementFailedException('SQL does not contain a statement');
            }

            $preparedSql = $statement->getSQL();
        } catch (SQLite3Exception $e) {
            throw new StatementFailedException(
                $e->getMessage(),
                $e->getCode(),
                $e,
            );
        } catch (Error $e) {
            // SQLite3::prepare() returns an uninitialized SQLite3Stmt object when the SQL only consists of comments or whitespace
            throw new StatementFailedException('SQL does not contain a statement', 0, $e);
        }

        // SQLite3::prepare() only considers the first statement and silently ignores everything that follows it
        if (trim(substr($sql, strlen($preparedSql))) !== '') {
            throw new StatementFailedException('SQL contains more than one statement');
        }

        if ($statement->paramCount() !== count($parameters)) {
            throw new ParameterMismatchException;
        }

        $position = 1;

        foreach ($parameters as $parameter) {
            $statement->bindValue($position++, $parameter);
        }

        return $statement;
    }

    abstract protected static function flags(): int;
}
