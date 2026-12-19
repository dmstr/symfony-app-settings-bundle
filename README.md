<!-- file generated with AI assistance: Claude Code - 2026-11-25 15:36:23 UTC -->

# dmstr/symfony-app-settings-bundle

[![Packagist](https://img.shields.io/packagist/v/dmstr/symfony-app-settings-bundle)](https://packagist.org/packages/dmstr/symfony-app-settings-bundle) [![Tests](https://github.com/dmstr/symfony-app-settings-bundle/actions/workflows/tests.yml/badge.svg)](https://github.com/dmstr/symfony-app-settings-bundle/actions/workflows/tests.yml) [![License](https://img.shields.io/packagist/l/dmstr/symfony-app-settings-bundle)](LICENSE)

Runtime application settings for Symfony and API Platform. The application and other bundles contribute settings *sections*, each described by one JSON schema; the values of a section are stored as JSON in one row, validated on every write, exposed as an admin-only API resource and as console commands, and read in code as typed values with the schema defaults applied. Because every section publishes its schema in the OpenAPI document, an admin panel can render one form per section without knowing the sections in advance.

## Installation

Requirements: PHP >= 8.5, Symfony 7.4 with FrameworkBundle, SecurityBundle and Console, API Platform 4.4, Doctrine ORM 3 and DBAL 3 with DoctrineMigrationsBundle, PostgreSQL (the table uses `UUID` and `JSONB` columns), [dmstr/openapi-json-schema-bundle](https://github.com/dmstr/openapi-json-schema-bundle) ^0.7.0, installed as a dependency.

```bash
composer require dmstr/symfony-app-settings-bundle
```

Symfony Flex registers the bundle. Without Flex, add it and the bundles it builds on to `config/bundles.php`:

```php
Symfony\Bundle\FrameworkBundle\FrameworkBundle::class => ['all' => true],
Symfony\Bundle\SecurityBundle\SecurityBundle::class => ['all' => true],
Doctrine\Bundle\DoctrineBundle\DoctrineBundle::class => ['all' => true],
Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle::class => ['all' => true],
ApiPlatform\Symfony\Bundle\ApiPlatformBundle::class => ['all' => true],
Dmstr\OpenApiJsonSchema\OpenApiJsonSchemaBundle::class => ['all' => true],
Dmstr\AppSettings\DmstrAppSettingsBundle::class => ['all' => true],
```

The bundle adds its migrations path to the application's; the migration creates the table `dmstr_app_setting`:

```bash
bin/console doctrine:migrations:migrate --no-interaction
```

## Configuration

The bundle has no configuration tree. It prepends its Doctrine mapping and its migrations path; API Platform finds its resource as a resource of a registered bundle ([docs/configuration.md](docs/configuration.md)). What the application decides is which sections exist and who may change them: the resource checks one permission attribute.

| Permission | Grants |
|---|---|
| `appsettings:setting:manage` | list, read and patch every section through the API |

The application needs a security voter that decides this attribute. Without one, every authenticated request gets 403, administrators included. [docs/permissions.md](docs/permissions.md) describes the voter contract and shows a minimal voter. The console commands and `SettingsWriter` check no permission.

## Usage

Contribute a section. Every service implementing the interface is registered by autoconfiguration, and the `default` keywords of the schema are the section defaults:

```php
use Dmstr\AppSettings\Contract\SettingsContributorInterface;

final class MailSettingsContributor implements SettingsContributorInterface
{
    public function getSectionKey(): string
    {
        return 'mail';
    }

    public function getSchema(): array
    {
        return [
            'title' => 'Mail',
            'properties' => [
                'sender' => ['type' => 'string', 'format' => 'email', 'default' => 'noreply@example.com'],
                'daily_limit' => ['type' => 'integer', 'minimum' => 0, 'default' => 500],
            ],
        ];
    }
}
```

Read a value in code; change it through the API or the console:

```php
$limit = $settingsReader->getInt('mail', 'daily_limit'); // 500 until something is stored
```

```bash
curl -X PATCH -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/merge-patch+json" \
  -d '{"values": {"daily_limit": 1000}}' \
  "https://example.com/api/admin/application_settings/$SECTION_ID"

bin/console app-settings:set mail daily_limit 1000
```

| Entry point | Purpose |
|---|---|
| `GET /api/admin/application_settings` | every registered section with its effective values |
| `GET /api/admin/application_settings/{id}` | one section |
| `PATCH /api/admin/application_settings/{id}` | change values with JSON Merge Patch |
| `app-settings [<section>]` | list the sections, or print one as JSON |
| `app-settings:set <section> <path> <value>` | set one value |
| `SettingsReader` service | typed reads with schema defaults |
| `SettingsWriter` service | validated writes from code, for example a seed |

## Features

- Sections contributed by the application and other bundles, one JSON schema each, defaults taken from the schema ([docs/sections.md](docs/sections.md))
- Section validators for rules a schema cannot express, run on every write path ([docs/sections.md](docs/sections.md#section-validators))
- Admin-only resource `ApplicationSetting` with deterministic ids, effective values, JSON Merge Patch and one violation per error ([docs/resources.md](docs/resources.md))
- One OpenAPI schema branch per section, so an admin panel builds its forms from the documentation ([docs/admin-panel.md](docs/admin-panel.md))
- Typed reads with schema defaults and validated writes from PHP ([docs/reading-and-writing.md](docs/reading-and-writing.md))
- A console counterpart for every API operation ([docs/console-commands.md](docs/console-commands.md))
- A permission attribute instead of roles, declared at a container tag ([docs/permissions.md](docs/permissions.md))
- Every write recorded when a Gedmo loggable listener is present ([docs/audit-log.md](docs/audit-log.md))

## Documentation

Detailed documentation: [docs/README.md](docs/README.md). Changes per release: [CHANGELOG.md](CHANGELOG.md).

## License

MIT, see [LICENSE](LICENSE).
