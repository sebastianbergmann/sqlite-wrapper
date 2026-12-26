[![No Maintenance Intended](https://unmaintained.tech/badge.svg)](https://unmaintained.tech/)
[![Latest Stable Version](https://poser.pugx.org/sebastian/sqlite-wrapper/v)](https://packagist.org/packages/sebastian/sqlite-wrapper)
[![CI Status](https://github.com/sebastianbergmann/sqlite-wrapper/workflows/CI/badge.svg)](https://github.com/sebastianbergmann/sqlite-wrapper/actions)
[![codecov](https://codecov.io/gh/sebastianbergmann/sqlite-wrapper/branch/main/graph/badge.svg)](https://codecov.io/gh/sebastianbergmann/sqlite-wrapper)

# sebastian/sqlite-wrapper

This is the counterpart of [sebastian/mysqli-wrapper](https://github.com/sebastianbergmann/mysqli-wrapper) for SQLite. It uses PHP's `sqlite3` extension, not PDO.

Just because this component can be installed using Composer does not mean that it is anything other than
example code. It is not production-ready. It is intended for study and learning purposes only.

The only reason this code exists as a reusable component is to make using it in example applications,
such as those for my "[Event-Based Testing](https://phpunit.expert/presentations/event-based-testing.html?ref=github)" and "[Testable Database Interaction](https://phpunit.expert/presentations/testable-database-interaction.html?ref=github)" presentations, easier for me.

## Differences from sebastian/mysqli-wrapper

* `connect()` expects the path to a database file, or `:memory:`. A database file that does not exist is not created.
* `SqliteReadingDatabaseConnection` opens the database file read-only.
* Foreign key constraints are enforced. This is not the default for SQLite.
* `query()` does not execute statements that write to the database, not even when they use `RETURNING`.
* Test cases that use the `Testing` trait implement `connectionForTesting()` instead of `configurationForTesting()`. This allows the code under test and the assertions to share a connection to an in-memory database.

Please note that this is a [low maintenance project](https://github.com/sebastianbergmann/sqlite-wrapper/blob/main/.github/CONTRIBUTING.md#low-maintenance-project).
