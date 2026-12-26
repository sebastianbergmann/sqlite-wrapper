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

use function assert;
use function file_get_contents;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\TestCase as PhpunitTestCase;
use SebastianBergmann\SqliteWrapper\SqliteDatabaseConnection;
use SebastianBergmann\SqliteWrapper\SqliteReadingDatabaseConnection;
use SebastianBergmann\SqliteWrapper\SqliteWritingDatabaseConnection;
use SQLite3;

abstract class TestCase extends PhpunitTestCase
{
    use Testing;

    /**
     * @var non-empty-string
     */
    private string $path;

    #[Before]
    protected function createDatabase(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sqlite-wrapper-');

        assert($path !== false);

        $this->path = $path;

        $schema = file_get_contents(__DIR__ . '/../fixture/schema.sql');

        assert($schema !== false);

        $this->nativeConnection()->exec($schema);
    }

    #[After]
    protected function deleteDatabase(): void
    {
        unlink($this->path);
    }

    protected function connectionForTesting(): SqliteDatabaseConnection
    {
        return $this->connectionForReadingAndWriting();
    }

    protected function connectionForReading(): SqliteReadingDatabaseConnection
    {
        return SqliteReadingDatabaseConnection::connect($this->path);
    }

    protected function connectionForWriting(): SqliteWritingDatabaseConnection
    {
        return SqliteWritingDatabaseConnection::connect($this->path);
    }

    protected function connectionForReadingAndWriting(): SqliteDatabaseConnection
    {
        return SqliteDatabaseConnection::connect($this->path);
    }

    protected function nativeConnection(): SQLite3
    {
        $connection = new SQLite3($this->path);

        $connection->enableExceptions(true);

        return $connection;
    }
}
