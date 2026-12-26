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

use function assert;
use SQLite3Exception;
use SQLite3Result;
use SQLite3Stmt;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise
 *
 * @internal This trait is not covered by the backward compatibility promise
 */
trait SqliteWritingDatabaseConnectionTrait
{
    /**
     * @param non-empty-string $sql
     *
     * @throws ParameterMismatchException
     * @throws StatementFailedException
     * @throws StatementReturnedResultException
     */
    public function execute(string $sql, float|int|string ...$parameters): true
    {
        $statement = $this->prepare($sql, $parameters);

        try {
            $result = $statement->execute();
        } catch (SQLite3Exception $e) {
            throw new StatementFailedException(
                $e->getMessage(),
                $e->getCode(),
                $e,
            );
        }

        assert($result instanceof SQLite3Result);

        if ($result->numColumns() !== 0) {
            throw new StatementReturnedResultException;
        }

        return true;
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
