<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:38:29 UTC -->

# Configuration

[Documentation index](README.md) · [Package README](../README.md)

The bundle has no configuration tree: the extension alias `dmstr_app_settings` accepts no keys, and the bundle reads no environment variables. The application configures it through code: sections ([sections.md](sections.md)), section validators, a voter ([permissions.md](permissions.md)) and optionally a Gedmo loggable listener ([audit-log.md](audit-log.md)).

## Prepended configuration

The bundle prepends the following configuration. Prepended configuration has a lower priority than the application's own, which can override it.

```yaml
doctrine:
    orm:
        mappings:
            DmstrAppSettings:
                type: attribute
                is_bundle: false
                dir: '<bundle>/src/Entity'
                prefix: 'Dmstr\AppSettings\Entity'
                alias: DmstrAppSettings

doctrine_migrations:
    migrations_paths:
        'Dmstr\AppSettings\Migrations': '<bundle>/migrations'
```

The bundle prepends no `api_platform.mapping.paths`. API Platform scans `src/Entity` of every registered bundle by itself, and it adds the application's default resource directories (`src/Entity`, `src/ApiResource`, `config/api_platform`) only while `mapping.paths` is empty; a path prepended by the bundle would drop the application's own resources. The resource `ApplicationSetting` is therefore found whether or not the application sets `mapping.paths`.

## Migration

The bundle ships one migration, `Dmstr\AppSettings\Migrations\Version20260930163000`, for PostgreSQL. It creates the table `dmstr_app_setting`:

| Column | Type |
|---|---|
| `id` | `UUID`, primary key |
| `section_key` | `VARCHAR(100)`, unique (`uniq_dmstr_app_setting_section_key`) |
| `values_json` | `JSONB`, the stored values only |
| `created_at`, `updated_at` | `TIMESTAMP(0) WITH TIME ZONE` |

The migration's class name is stored in the application's migrations table, so it will not be renamed.

## Services and tags

| Service | Role |
|---|---|
| `Dmstr\AppSettings\Registry\SectionRegistry` | collects the services tagged `dmstr_app_settings.contributor` |
| `Dmstr\AppSettings\Registry\SectionValidatorRegistry` | collects the services tagged `dmstr_app_settings.section_validator` |
| `Dmstr\AppSettings\Reader\SettingsReader` | typed reads |
| `Dmstr\AppSettings\Writer\SettingsWriter` | validated writes |
| `Dmstr\AppSettings\Command\ApplicationSettingsCommand`, `...\ApplicationSettingsSetCommand` | `app-settings`, `app-settings:set` |
| `Dmstr\AppSettings\State\SectionCollectionProvider`, `...\SectionItemProvider` | state providers of the resource |
| `Dmstr\AppSettings\Validator\MatchesSectionSchemaValidator` | validator of the class constraint `MatchesSectionSchema` |
| `Dmstr\AppSettings\OpenApi\SectionSchemaFactoryDecorator` | decorates `api_platform.json_schema.schema_factory` with priority 20, see [admin-panel.md](admin-panel.md) |
| `Dmstr\AppSettings\Security\AppSettingsPermissions` | carrier of the tag `za7_core.permission` |

All services are private. Autoconfiguration adds the tag `dmstr_app_settings.contributor` to every `SettingsContributorInterface` and `dmstr_app_settings.section_validator` to every `SectionValidatorInterface`; the tag names are the constants `DmstrAppSettingsBundle::CONTRIBUTOR_TAG` and `DmstrAppSettingsBundle::SECTION_VALIDATOR_TAG`.

## Public constants

| Constant | Value |
|---|---|
| `SectionRegistry::NAMESPACE` | `b7f3c2a1-5e4d-4c6b-9a8f-1e2d3c4b5a69`, the UUID v5 namespace of the section ids |
| `SectionRegistry::KEY_PATTERN` | `/^[a-z][a-z0-9_]*$/` |
| `SectionRegistry::KEY_MAX_LENGTH` | `100` |
| `SectionRegistry::DISCRIMINATOR` | `section_key` |
| `AppSettingsPermissions::SETTING_MANAGE` | `appsettings:setting:manage` |
| `MatchesSectionSchema::SCHEMA_MISMATCH_ERROR` | `6f0f2d7e-3c41-4b8e-9d0a-5a1e7c2b9f01` |
| `MatchesSectionSchema::UNKNOWN_SECTION_ERROR` | `6f0f2d7e-3c41-4b8e-9d0a-5a1e7c2b9f02` |
| `MatchesSectionSchema::SECTION_RULE_ERROR` | `6f0f2d7e-3c41-4b8e-9d0a-5a1e7c2b9f03` |

## Exceptions

All in `Dmstr\AppSettings\Exception`:

| Class | Extends | Thrown when |
|---|---|---|
| `InvalidSectionException` | `\LogicException` | a contributor returns an invalid section key |
| `DuplicateSectionKeyException` | `\LogicException` | two contributors return the same key |
| `UnknownSectionException` | `\InvalidArgumentException` | a section key is not registered, also from a section validator |
| `UnknownSettingException` | `\InvalidArgumentException` | `SettingsReader` gets a path the schema does not declare |
| `InvalidSettingsException` | `\InvalidArgumentException` | `SettingsWriter::patch()` produces invalid values |

See also: [sections.md](sections.md), [permissions.md](permissions.md), [development.md](development.md)
