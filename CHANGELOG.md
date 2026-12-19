<!-- file generated with AI assistance: Claude Code - 2026-11-25 15:36:23 UTC -->

# Changelog

All notable changes to this bundle. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [SemVer](https://semver.org/) and come from the Git tags.

## [Unreleased]

## [0.2.2] - 2026-12-19

### Changed

- README restructured into Introduction, Installation, Configuration, Usage and Features; the details moved to `docs/` (sections, resources, admin panel, reading and writing, console commands, permissions, audit log, configuration, upgrading, development).
- The package description mentions the section validators and the console commands.

### Fixed

- The PHPDoc of `SettingsContributorInterface::getSchema()` said the registry enforces `additionalProperties: false`; it sets it only when the schema does not.
- Registering the bundle no longer removes the application's own API Platform resources. The bundle prepended `api_platform.mapping.paths`, and API Platform adds the application's default resource directories (`src/Entity`, `src/ApiResource`, `config/api_platform`) only while that list is empty. The prepend is gone: API Platform finds the bundle's `src/Entity` as a directory of a registered bundle, with or without mapping paths of the application.

## [0.2.1] - 2026-12-15

### Changed

- Requires `dmstr/openapi-json-schema-bundle` `^0.7.0`; `^0.5` and `^0.6` are no longer allowed. The bundle's own code is unchanged: it does not call the dependency's `InputSchemaValidator`, whose exception classes changed in 0.7.0.

## [0.2.0] - 2026-12-14

Rules beyond the schema, and a console for every section.

### Added

- Section validators: a service implementing `SectionValidatorInterface` (autoconfigured, tag `dmstr_app_settings.section_validator`) checks the values of one section beyond its JSON schema, for example that a referenced record exists. It runs after the schema check on every write and reports `SectionViolation`s, which become violations at `values/<json pointer>` with the code `MatchesSectionSchema::SECTION_RULE_ERROR`. A validator of an undeclared section throws `UnknownSectionException`.
- Console commands, generic for every section: `app-settings` lists the sections, `app-settings <section>` prints one as JSON (effective and stored values), `app-settings:set <section> <path> <value>` sets one value with the merge semantics and the validation of the `PATCH` operation.
- `SettingsWriter::patch()` for writes from application code (a seed, a command), with the same validation; it throws `InvalidSettingsException` and stores nothing when the result is invalid.
- `SettingsReader::getStoredValues()`: only what is stored for a section, without the defaults.

### Changed

- `symfony/console` `^7.4` is a requirement now (it was a development dependency).
- `MatchesSectionSchemaValidator` takes the `SectionValidatorRegistry` as a second constructor argument. The service definition of the bundle passes it; only code that constructs the validator itself has to follow.

### Requirements

- Unchanged: PHP >= 8.5, Symfony 7.4, API Platform 4.4, Doctrine ORM 3, Doctrine DBAL 3, PostgreSQL, `dmstr/openapi-json-schema-bundle` 0.5 or 0.6.

## [0.1.1] - 2026-12-14

Installable next to applications on the current dmstr dependency lines.

### Changed

- `dmstr/openapi-json-schema-bundle` is allowed as `^0.5 || ^0.6`. The bundle uses only the `#[JsonSchema]` attribute and `JsonSchemaProviderInterface`, not `SchemaRegistry::getUnifiedSchema()`, so the 0.6 changes (boolean `false` schema without providers, `array|bool` return type) need no code change; both PHPUnit suites pass on 0.5.0 and 0.6.1.

### Requirements

- PHP >= 8.5, Symfony 7.4, API Platform 4.4, Doctrine ORM 3, Doctrine DBAL 3, PostgreSQL, `dmstr/openapi-json-schema-bundle` 0.5 or 0.6.

## [0.1.0] - 2026-11-25

Initial public release.

### Added

- Settings sections contributed through `SettingsContributorInterface` (autoconfigured), one JSON schema each, with defaults taken from the schema's `default` keywords.
- The admin-only API Platform resource `ApplicationSetting` (`GET` collection, `GET` item, `PATCH` with JSON Merge Patch), validated against the section schema, with one OpenAPI schema branch per section.
- `SettingsReader` for typed reads with schema defaults.
- The permission `appsettings:setting:manage`, announced at the container tag `za7_core.permission`; the host application provides the voter.
- The migration `Dmstr\AppSettings\Migrations\Version20260930163000` (table `dmstr_app_setting`, PostgreSQL).
- PHPUnit suites `unit` and `integration` (test kernel, PostgreSQL) and a GitHub Action.

### Requirements

- Licence: MIT.
- PHP >= 8.5, Symfony 7.4, API Platform 4.4, Doctrine ORM 3, Doctrine DBAL 3, PostgreSQL.

[Unreleased]: https://github.com/dmstr/symfony-app-settings-bundle/compare/0.2.2...HEAD
[0.2.2]: https://github.com/dmstr/symfony-app-settings-bundle/compare/0.2.1...0.2.2
[0.2.1]: https://github.com/dmstr/symfony-app-settings-bundle/compare/0.2.0...0.2.1
[0.2.0]: https://github.com/dmstr/symfony-app-settings-bundle/releases/tag/0.2.0
[0.1.1]: https://github.com/dmstr/symfony-app-settings-bundle/releases/tag/0.1.1
[0.1.0]: https://github.com/dmstr/symfony-app-settings-bundle/releases/tag/0.1.0
