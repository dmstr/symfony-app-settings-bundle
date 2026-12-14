<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:38:29 UTC -->

# Development

[Documentation index](README.md) · [Package README](../README.md)

The tests need PHP 8.5 with `pdo_pgsql` and Composer; the repository ships no container setup. The PHPUnit configuration `phpunit.dist.xml` has two suites:

| Suite | Directory | Needs |
|---|---|---|
| `unit` | `tests/Unit` | neither a kernel nor a database |
| `integration` | `tests/Integration` | the test kernel; tests in the group `database` also need PostgreSQL |

```bash
composer install
vendor/bin/phpunit --testsuite unit
DATABASE_URL="postgresql://app:app@127.0.0.1:5432/app_settings_test?serverVersion=18&charset=utf8" \
    vendor/bin/phpunit --testsuite integration
```

Without a PostgreSQL server, run the rest of the integration suite with `vendor/bin/phpunit --testsuite integration --exclude-group database`. The default `DATABASE_URL` in `phpunit.dist.xml` is the one above; an environment variable takes precedence.

The integration suite boots `tests/Kernel/TestKernel.php`, a minimal host application with three test sections (`tests/Fixtures`), a header-based test authenticator (`X-Test-Roles`, `X-Test-User`, `X-Test-Auth`), a test permission voter that follows the contract in [permissions.md](permissions.md), and dmstr/doctrine-audit-log-bundle with a test actor provider. The schema is created by running the migrations, this bundle's own one included.

CI is the GitHub Action `.github/workflows/tests.yml`: PHP 8.5, a PostgreSQL 18 service container, `composer validate --strict` and both suites, for pushes to `main`, `master` and `feature/**` and for pull requests.

See also: [configuration.md](configuration.md)
