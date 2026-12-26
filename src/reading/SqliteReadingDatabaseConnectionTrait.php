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
use function assert;
use SQLite3Exception;
use SQLite3Result;
use SQLite3Stmt;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise
 *
 * @internal This trait is not covered by the backward compatibility promise
 */
trait SqliteReadingDatabaseConnectionTrait
{
    /**
     * @param non-empty-string $sql
     *
     * @throws ParameterMismatchException
     * @throws StatementDidNotReturnResultException
     * @throws StatementFailedException
     *
     * @return list<array<non-empty-string, float|int|string>>
     */
    public function query(string $sql, float|int|string ...$parameters): array
    {
        $statement = $this->prepare($sql, $parameters);

        // Fetching from an SQLite3Result object executes the statement again, a statement that writes must therefore not be executed here
        if (!$statement->readOnly()) {
            throw new StatementDidNotReturnResultException;
        }

        try {
            $result = $statement->execute();

            assert($result instanceof SQLite3Result);

            if ($result->numColumns() === 0) {
                throw new StatementDidNotReturnResultException;
            }

            /* @phpstan-ignore return.type */
            return $result->fetchAll(SQLITE3_ASSOC);
        } catch (SQLite3Exception $e) {
            throw new StatementFailedException(
                $e->getMessage(),
                $e->getCode(),
                $e,
            );
        }
    }

    /**
     * @param non-empty-string        $sql
     * @param array<float|int|string> $parameters
     *
     * @throws ParameterMismatchException
     * @throws StatementFailedException
     */
    abstract protected function prepare(string $sql, array $parameters): SQLite3Stmt;
}
