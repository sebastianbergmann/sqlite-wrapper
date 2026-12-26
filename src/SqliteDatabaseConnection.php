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

use const SQLITE3_OPEN_READWRITE;

/**
 * @no-named-arguments Parameter names are not covered by the backward compatibility promise
 */
final readonly class SqliteDatabaseConnection extends AbstractSqliteDatabaseConnection implements ReadingDatabaseConnection, WritingDatabaseConnection
{
    use SqliteReadingDatabaseConnectionTrait;
    use SqliteWritingDatabaseConnectionTrait;

    protected static function flags(): int
    {
        return SQLITE3_OPEN_READWRITE;
    }
}
