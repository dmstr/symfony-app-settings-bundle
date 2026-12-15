<!-- file generated with AI assistance: Claude Code - 2026-11-25 15:36:23 UTC -->

# CLAUDE.md

This is a public open-source package maintained under github.com/dmstr.

Symfony bundle for runtime application settings: sections contributed by the application or other bundles, one JSON schema each, stored as JSON per section in PostgreSQL, validated on write (schema, then section validators), exposed as the admin-only API Platform resource `ApplicationSetting` under `/api/admin/application_settings` with the console counterparts `app-settings` and `app-settings:set`, and readable as typed values through `SettingsReader`. See `README.md` and `docs/` for the concepts.

## Language policy

**Everything in this repository is in English**: commit messages, code, comments, documentation, test names and test data, and all communication about the repository (pull request titles and descriptions, code review, issues, and chat with the coding assistant). These packages are public and English-only; do not reference private projects, internal trackers or company internals.

## Testing

See [docs/development.md](docs/development.md). Test helpers live only under `tests/`.

## Requirements

PHP >= 8.5 (see `composer.json`).

## Invariants

- The migration class `Dmstr\AppSettings\Migrations\Version20260930163000` and the migrations path `__DIR__.'/../migrations'` in `DmstrAppSettingsBundle` never change: applications store the class name.
- The bundle checks only the permission `appsettings:setting:manage` (`Dmstr\AppSettings\Security\AppSettingsPermissions`, tagged `za7_core.permission` in `config/services.yaml`) with `is_granted()` and subject `null`. No `ROLE_*` name appears in `src/` or `config/`, and in the docs only in the voter examples of `docs/permissions.md`; the host application maps permissions to roles through its own voter. A new permission gets a constant, a tag, a test and an update of the README and `docs/permissions.md` in the same change.
- Every write path validates the constraint `MatchesSectionSchema` on the `ApplicationSetting` entity, which checks the section schema and then runs the section validators (`SectionValidatorInterface`): the `PATCH` operation through API Platform, `app-settings:set` and application code through `SettingsWriter`. A new write path goes through `SettingsWriter` or validates the entity the same way; none may store values unvalidated, because applications hang rules on the validators that the schema cannot express.
- The console commands and `SettingsWriter` check no permission; the README and `docs/permissions.md` say so. Every API operation keeps a console counterpart.
